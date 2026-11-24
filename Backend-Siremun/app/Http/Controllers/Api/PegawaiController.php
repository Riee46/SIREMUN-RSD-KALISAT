<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    /**
     * Menampilkan daftar seluruh data pegawai (Fitur Pencarian & Filter)
     * Sesuai Dokumen Sprint 2 Poin 2.1.1 & 2.1.2
     */
    public function index(Request $request)
    {
        $query = Pegawai::with('akun');

        // Fitur Pencarian (Berdasarkan Nama Pegawai, NIP, atau NIK)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pegawai', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // Filter Unit Kerja
        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', $request->unit_kerja);
        }

        // Filter Profesi
        if ($request->filled('profesi')) {
            $query->where('profesi', $request->profesi);
        }

        // Dukungan Paginasi: jika per_page = 'all' tampilkan semua, jika tidak gunakan paginate
        if ($request->query('per_page') === 'all') {
            $pegawai = $query->orderBy('nama_pegawai', 'asc')->get();
        } else {
            $perPage = (int) $request->input('per_page', 10);
            $pegawai = $query->orderBy('nama_pegawai', 'asc')->paginate($perPage);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar data pegawai berhasil dimuat',
            'data' => $pegawai
        ], 200);
    }

    /**
     * Menampilkan detail lengkap data satu pegawai (Data SIMPEG & Akun)
     * Sesuai Dokumen Sprint 2 Poin 2.1.1
     */
    public function show($id_pegawai)
    {
        // Cari berdasarkan id_pegawai, NIP, atau NIK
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

        $idPegawai = $request->input('id_pegawai');
        if (empty($idPegawai)) {
            $count = Pegawai::count() + 1;
            do {
                $idPegawai = 'PEG-' . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
                $count++;
            } while (Pegawai::where('id_pegawai', $idPegawai)->exists());
        }

        $pegawai = Pegawai::create([
            'id_pegawai' => $idPegawai,
            'nik' => $request->nik,
            'nip' => $request->input('nip') ?: $request->nik,
            'nama_pegawai' => $request->nama_pegawai,
            'profesi' => $request->profesi,
            'jabatan' => $request->jabatan,
            'unit_kerja' => $request->unit_kerja,
        ]);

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

        // Lepas tautan akun jika ada sebelum menghapus pegawai
        Akun::where('id_pegawai', $pegawai->id_pegawai)->update(['id_pegawai' => null]);
        $pegawai->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data pegawai berhasil dihapus.',
        ], 200);
    }
}