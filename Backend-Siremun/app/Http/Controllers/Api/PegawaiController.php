<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use App\Models\SimpegPegawaiSumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    /**
     * Tautkan otomatis akun yang belum memiliki id_pegawai berdasarkan kecocokan NIK atau NIP
     * agar relasi pegawai.akun (email & nomor_whatsapp) selalu tersinkronisasi untuk UI DetailPegawai
     */
    private function autoLinkUnlinkedAkun(): int
    {
        $unlinkedAkuns = Akun::whereNull('id_pegawai')->get();
        $linkedCount = 0;

        foreach ($unlinkedAkuns as $akun) {
            $pegawai = null;
            if (!empty($akun->nik)) {
                $pegawai = Pegawai::where('nik', $akun->nik)->first();
            }
            if (!$pegawai && !empty($akun->nip)) {
                $pegawai = Pegawai::where('nip', $akun->nip)->first();
            }

            if ($pegawai) {
                $alreadyUsed = Akun::where('id_pegawai', $pegawai->id_pegawai)
                    ->where('id_akun', '!=', $akun->id_akun)
                    ->exists();

                if (!$alreadyUsed) {
                    $akun->id_pegawai = $pegawai->id_pegawai;
                    $akun->save();
                    $linkedCount++;
                }
            }
        }

        return $linkedCount;
    }

    /**
     * Generate ID Pegawai baru dengan format PEG-XXX
     */
    private function generateIdPegawai(): string
    {
        $count = Pegawai::count() + 1;
        do {
            $idPegawai = 'PEG-' . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $count++;
        } while (Pegawai::where('id_pegawai', $idPegawai)->exists());

        return $idPegawai;
    }

    /**
     * Menampilkan daftar seluruh data tenaga medis SIMPEG (Fitur Pencarian & Filter)
     * Sesuai Dokumen Sprint 2 Poin 2.1.1 & 2.1.2 serta kontrak PegawaiService.ts
     */
    public function index(Request $request)
    {
        $this->autoLinkUnlinkedAkun();

        $query = Pegawai::with('akun');

        // Filter bersih tenaga medis: kecualikan baris non-medis struktural murni (role super_admin tanpa profesi medis)
        // kecuali diminta eksplisit lewat ?include_non_medis=1
        if (!$request->boolean('include_non_medis', false)) {
            $query->where(function ($q) {
                $q->whereDoesntHave('akun', function ($sub) {
                    $sub->where('role', 'super_admin');
                })->orWhere(function ($medisCheck) {
                    $medisCheck->whereNotNull('profesi')
                        ->whereNotIn('profesi', ['', '-', 'Super Admin', 'Superadmin', 'Administrator', 'Admin']);
                });
            });
        }

        // Fitur Pencarian (Berdasarkan Nama Pegawai, NIP, NIK, Profesi, atau Email/WA Akun)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pegawai', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('profesi', 'like', "%{$search}%")
                    ->orWhereHas('akun', function ($sub) use ($search) {
                        $sub->where('email', 'like', "%{$search}%")
                            ->orWhere('nomor_whatsapp', 'like', "%{$search}%");
                    });
            });
        }

        // Filter Unit Kerja
        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', $request->unit_kerja);
        }

        // Filter Profesi
        if ($request->filled('profesi') && !in_array(strtolower((string) $request->profesi), ['semua', 'all', 'semua profesi'], true)) {
            $query->where('profesi', $request->profesi);
        }

        // Dukungan Paginasi sesuai PegawaiService.ts
        if ($request->query('per_page') === 'all') {
            $pegawai = $query->orderBy('nama_pegawai', 'asc')->get();
        } else {
            $perPage = max(1, (int) $request->input('per_page', 10));
            $pegawai = $query->orderBy('nama_pegawai', 'asc')->paginate($perPage);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar data pegawai berhasil dimuat',
            'data' => $pegawai
        ], 200);
    }

    /**
     * POST /api/pegawai/sync-simpeg
     * Membaca dari tabel `simpeg_pegawai_sumber` di database utama SIREMUN (tanpa koneksi database terpisah),
     * memfilter hanya kategori Tenaga Medis, lalu melakukan updateOrCreate ke tabel `pegawai` berdasarkan nip atau nik.
     */
    public function syncSimpeg(Request $request)
    {
        if (!Schema::hasTable('simpeg_pegawai_sumber')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tabel sumber SIMPEG (simpeg_pegawai_sumber) belum tersedia. Silakan jalankan migrasi terlebih dahulu.',
            ], 500);
        }

        $sumberList = SimpegPegawaiSumber::orderBy('id', 'asc')->get();
        $totalSumber = $sumberList->count();

        $tenagaMedisList = $sumberList->filter(fn(SimpegPegawaiSumber $item) => $item->isTenagaMedis())->values();
        $totalNonMedisDilewati = $totalSumber - $tenagaMedisList->count();

        $jumlahDataBaru = 0;
        $jumlahDataDiperbarui = 0;

        foreach ($tenagaMedisList as $src) {
            $nik = trim((string) $src->nik);
            $nip = trim((string) ($src->nip ?? ''));
            if ($nik === '') {
                continue;
            }

            // Cari pegawai eksisting berdasarkan NIP (jika ada) atau NIK
            $existing = null;
            if ($nip !== '') {
                $existing = Pegawai::where('nip', $nip)->first();
            }
            if (!$existing) {
                $existing = Pegawai::where('nik', $nik)->first();
            }

            $payloadUpdate = [
                'nik' => $nik,
                'nip' => $nip !== '' ? $nip : $nik,
                'nama_pegawai' => $src->nama,
                'profesi' => $src->kategori_profesi,
                'jabatan' => $src->jabatan ?: 'Tenaga Medis',
                'unit_kerja' => $src->unit_kerja ?: 'RSD Kalisat',
            ];

            if ($existing) {
                $existing->update($payloadUpdate);
                $targetPegawai = $existing;
                $jumlahDataDiperbarui++;
            } else {
                $targetPegawai = Pegawai::updateOrCreate(
                    ['nik' => $nik],
                    array_merge(['id_pegawai' => $this->generateIdPegawai()], $payloadUpdate)
                );
                $jumlahDataBaru++;
            }

            // Sinkronkan data akun yang tertaut (nama, profesi, nip, nomor_whatsapp jika kosong)
            $akun = Akun::where('id_pegawai', $targetPegawai->id_pegawai)
                ->orWhere('nik', $nik)
                ->when($nip !== '', fn($q) => $q->orWhere('nip', $nip))
                ->first();

            if ($akun) {
                $dirty = false;
                if (empty($akun->id_pegawai)) {
                    $akun->id_pegawai = $targetPegawai->id_pegawai;
                    $dirty = true;
                }
                if (Schema::hasColumn('akun', 'nama') && !empty($src->nama)) {
                    $akun->nama = $src->nama;
                    $dirty = true;
                }
                if (Schema::hasColumn('akun', 'profesi') && !empty($src->kategori_profesi)) {
                    $akun->profesi = $src->kategori_profesi;
                    $dirty = true;
                }
                if (Schema::hasColumn('akun', 'nip') && $nip !== '') {
                    $akun->nip = $nip;
                    $dirty = true;
                }
                if (Schema::hasColumn('akun', 'nomor_whatsapp') && empty($akun->nomor_whatsapp) && !empty($src->nomor_whatsapp)) {
                    $akun->nomor_whatsapp = $src->nomor_whatsapp;
                    $dirty = true;
                }
                if ($dirty) {
                    $akun->save();
                }
            }
        }

        $akunTertaut = $this->autoLinkUnlinkedAkun();

        return response()->json([
            'status' => 'success',
            'message' => "Sinkronisasi SIMPEG berhasil: {$tenagaMedisList->count()} Tenaga Medis diproses ({$jumlahDataBaru} baru, {$jumlahDataDiperbarui} diperbarui).",
            'data' => [
                'total_sumber_simpeg' => $totalSumber,
                'total_tenaga_medis_diproses' => $tenagaMedisList->count(),
                'total_non_medis_dilewati' => $totalNonMedisDilewati,
                'jumlah_data_baru' => $jumlahDataBaru,
                'jumlah_data_diperbarui' => $jumlahDataDiperbarui,
                'ditambahkan' => $jumlahDataBaru,
                'diperbarui' => $jumlahDataDiperbarui,
                'akun_tertaut_baru' => $akunTertaut,
                'total_pegawai_aktif' => Pegawai::count(),
            ],
        ], 200);
    }

    /**
     * Menampilkan detail lengkap data satu pegawai (Data SIMPEG & Akun)
     * Sesuai Dokumen Sprint 2 Poin 2.1.1
     */
    public function show($id_pegawai)
    {
        $this->autoLinkUnlinkedAkun();

        $pegawai = Pegawai::with('akun')
            ->where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan dalam sistem SIMPEG RSD Kalisat'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail data pegawai berhasil dimuat',
            'data' => [
                'id_pegawai' => $pegawai->id_pegawai,
                'nik' => $pegawai->nik,
                'nip' => $pegawai->nip,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'profesi' => $pegawai->profesi,
                'jabatan' => $pegawai->jabatan,
                'unit_kerja' => $pegawai->unit_kerja,
                'sumber_data' => $pegawai->sumber_data ?? 'SIMPEG',
                'terdaftar_sejak' => $pegawai->created_at?->format('d-m-Y H:i'),
                'akun' => $pegawai->akun ? [
                    'id_akun' => $pegawai->akun->id_akun,
                    'role' => $pegawai->akun->role,
                    'email' => $pegawai->akun->email,
                    'nomor_whatsapp' => $pegawai->akun->nomor_whatsapp,
                ] : null,
                'detail_simpeg' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nik' => $pegawai->nik,
                    'nip' => $pegawai->nip,
                    'nama_pegawai' => $pegawai->nama_pegawai,
                    'profesi' => $pegawai->profesi,
                    'jabatan' => $pegawai->jabatan,
                    'unit_kerja' => $pegawai->unit_kerja,
                    'sumber_data' => $pegawai->sumber_data ?? 'SIMPEG',
                    'terdaftar_sejak' => $pegawai->created_at?->format('d-m-Y H:i'),
                ],
                'informasi_akun' => $pegawai->akun ? [
                    'id_akun' => $pegawai->akun->id_akun,
                    'role' => $pegawai->akun->role,
                    'email' => $pegawai->akun->email,
                    'nomor_whatsapp' => $pegawai->akun->nomor_whatsapp,
                    'status_akun' => 'Aktif',
                ] : null
            ]
        ], 200);
    }

    /**
     * Melihat Riwayat Remunerasi Pegawai Berdasarkan Periode
     * Sesuai Dokumen Sprint 2 Poin 2.1.3
     */
    public function riwayatRemunerasi(Request $request, $id_pegawai)
    {
        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan'
            ], 404);
        }

        $idPeriode = $request->query('id_periode');

        $query = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $pegawai->id_pegawai);

        if ($idPeriode) {
            $query->where('id_periode', $idPeriode);
        }

        $riwayat = $query->orderBy('id_periode', 'desc')->get();

        if ($riwayat->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Riwayat remunerasi tidak tersedia pada periode ini',
                'data' => []
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Riwayat remunerasi pegawai berhasil dimuat',
            'data' => [
                'pegawai' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_pegawai' => $pegawai->nama_pegawai,
                    'nip' => $pegawai->nip,
                    'profesi' => $pegawai->profesi,
                ],
                'riwayat' => $riwayat
            ]
        ], 200);
    }

    /**
     * POST /api/pegawai
     * Menambahkan data master pegawai baru (Khusus Super Admin)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_pegawai' => 'nullable|string|max:20|unique:pegawai,id_pegawai',
            'nik' => 'required|string|max:20|unique:pegawai,nik',
            'nip' => 'nullable|string|max:30|unique:pegawai,nip',
            'nama_pegawai' => 'required|string|max:150',
            'profesi' => 'nullable|string|max:100',
            'jabatan' => 'nullable|string|max:100',
            'unit_kerja' => 'nullable|string|max:150',
        ], [
            'id_pegawai.unique' => 'ID Pegawai sudah terdaftar.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah terdaftar pada pegawai lain.',
            'nip.unique' => 'NIP sudah terdaftar pada pegawai lain.',
            'nama_pegawai.required' => 'Nama pegawai wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $idPegawai = $request->input('id_pegawai') ?: $this->generateIdPegawai();

        $pegawai = Pegawai::create([
            'id_pegawai' => $idPegawai,
            'nik' => $request->nik,
            'nip' => $request->input('nip') ?: $request->nik,
            'nama_pegawai' => $request->nama_pegawai,
            'profesi' => $request->profesi,
            'jabatan' => $request->jabatan,
            'unit_kerja' => $request->unit_kerja,
        ]);

        $this->autoLinkUnlinkedAkun();
        $pegawai->load('akun');

        return response()->json([
            'status' => 'success',
            'message' => 'Data pegawai berhasil ditambahkan.',
            'data' => $pegawai,
        ], 201);
    }

    /**
     * PUT /api/pegawai/{id_pegawai}
     * Memperbarui data master pegawai & sinkronisasi ke tabel akun jika tertaut (Khusus Super Admin)
     */
    public function update(Request $request, $id_pegawai)
    {
        $pegawai = Pegawai::with('akun')
            ->where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nik' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('pegawai', 'nik')->ignore($pegawai->id_pegawai, 'id_pegawai')],
            'nip' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('pegawai', 'nip')->ignore($pegawai->id_pegawai, 'id_pegawai')],
            'nama_pegawai' => 'sometimes|required|string|max:150',
            'profesi' => 'nullable|string|max:100',
            'jabatan' => 'nullable|string|max:100',
            'unit_kerja' => 'nullable|string|max:150',
        ], [
            'nik.unique' => 'NIK sudah digunakan oleh pegawai lain.',
            'nip.unique' => 'NIP sudah digunakan oleh pegawai lain.',
            'nama_pegawai.required' => 'Nama pegawai tidak boleh kosong.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        if ($request->filled('nik')) {
            $pegawai->nik = $request->nik;
        }
        if ($request->filled('nip')) {
            $pegawai->nip = $request->nip;
        }
        if ($request->filled('nama_pegawai')) {
            $pegawai->nama_pegawai = $request->nama_pegawai;
        }
        if ($request->exists('profesi')) {
            $pegawai->profesi = $request->profesi;
        }
        if ($request->exists('jabatan')) {
            $pegawai->jabatan = $request->jabatan;
        }
        if ($request->exists('unit_kerja')) {
            $pegawai->unit_kerja = $request->unit_kerja;
        }

        $pegawai->save();

        // Sinkronkan perubahan data ke tabel akun jika tertaut
        if ($pegawai->akun) {
            $akunUpdate = [];
            if ($request->filled('nama_pegawai') && Schema::hasColumn('akun', 'nama')) {
                $akunUpdate['nama'] = $pegawai->nama_pegawai;
            }
            if ($request->filled('nik') && Schema::hasColumn('akun', 'nik')) {
                $akunUpdate['nik'] = $pegawai->nik;
            }
            if ($request->filled('nip') && Schema::hasColumn('akun', 'nip')) {
                $akunUpdate['nip'] = $pegawai->nip;
            }
            if ($request->exists('profesi') && Schema::hasColumn('akun', 'profesi')) {
                $akunUpdate['profesi'] = $pegawai->profesi;
            }
            if ($request->filled('email') && Schema::hasColumn('akun', 'email')) {
                $akunUpdate['email'] = $request->input('email');
            }
            if ($request->filled('nomor_whatsapp') && Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $akunUpdate['nomor_whatsapp'] = $request->input('nomor_whatsapp');
            }
            if (!empty($akunUpdate)) {
                Akun::where('id_pegawai', $pegawai->id_pegawai)->update($akunUpdate);
            }
        }

        $pegawai->load('akun');

        return response()->json([
            'status' => 'success',
            'message' => 'Data pegawai berhasil diperbarui.',
            'data' => $pegawai,
        ], 200);
    }

    /**
     * DELETE /api/pegawai/{id_pegawai}
     * Menghapus data master pegawai (Khusus Super Admin)
     */
    public function destroy($id_pegawai)
    {
        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan.',
            ], 404);
        }

        Akun::where('id_pegawai', $pegawai->id_pegawai)->update(['id_pegawai' => null]);
        $pegawai->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data pegawai berhasil dihapus.',
        ], 200);
    }
}
