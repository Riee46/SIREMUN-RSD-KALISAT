<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\Pelayanan;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RemunerasiController extends Controller
{
    /**
     * Menampilkan daftar tenaga medis beserta ringkasan hasil perhitungan remunerasi
     * Sesuai Dokumen Sprint 2 Poin 2.2.3 & 2.2.5
     * Akses: Super Admin & Ketua Remunerasi
     */
    public function index(Request $request)
    {
        // 1. Tentukan Periode (default periode terbaru jika tidak dipilih)
        $idPeriode = $request->query('id_periode');
        $periodeAktif = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia.'
            ], 404);
        }

        // 2. Query data pegawai beserta hasil perhitungannya di periode terkait
        $query = Pegawai::with([
            'akun',
            'perhitunganRemunerasi' => function ($q) use ($periodeAktif) {
                $q->where('id_periode', $periodeAktif->id_periode);
            }
        ]);

        // Filter status verifikasi (misal: belum_diajukan, menunggu_verifikasi, perubahan_pengajuan, terverifikasi)
        if ($request->filled('status_verifikasi')) {
            $status = $request->status_verifikasi;
            $query->whereHas('perhitunganRemunerasi', function ($q) use ($periodeAktif, $status) {
                $q->where('id_periode', $periodeAktif->id_periode)
                    ->where('status_perhitungan', $status);
            });
        }

        // Fitur Pencarian Nama/NIP
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pegawai', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        $pegawaiList = $query->orderBy('nama_pegawai', 'asc')->paginate($perPage);

        // Transformasi payload response
        $pegawaiList->getCollection()->transform(function ($pegawai) {
            $remun = $pegawai->perhitunganRemunerasi->first();

            return [
                'id_pegawai' => $pegawai->id_pegawai,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'nip' => $pegawai->nip,
                'profesi' => $pegawai->profesi,
                'unit_kerja' => $pegawai->unit_kerja,
                'remunerasi' => $remun ? [
                    'id_perhitungan' => $remun->id_perhitungan,
                    'total_pelayanan' => (int) $remun->total_pelayanan,
                    'total_pasien' => (int) $remun->total_pasien,
                    'total_bruto' => (float) $remun->total_bruto,
                    'total_pajak' => (float) $remun->total_pajak,
                    'total_diterima' => (float) $remun->total_diterima,
                    'total_diterima_format' => 'Rp ' . number_format($remun->total_diterima, 0, ',', '.'),
                    'status_verifikasi' => $remun->status_perhitungan ?? 'belum_diajukan',
                ] : null
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar data remunerasi berhasil dimuat',
            'data' => [
                'periode' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                ],
                'remunerasi_pegawai' => $pegawaiList
            ]
        ], 200);
    }

    /**
     * Menampilkan detail komponen dan rincian remunerasi satu tenaga medis
     * Sesuai Dokumen Sprint 2 Poin 2.2.3 & 2.3.1
     * Akses: Super Admin & Ketua Remunerasi
     */
    public function show(Request $request, $id_pegawai)
    {
        $idPeriode = $request->query('id_periode');
        $periodeAktif = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan.'
            ], 404);
        }

        $remunerasi = PerhitunganRemunerasi::where('id_pegawai', $pegawai->id_pegawai)
            ->when($periodeAktif, fn($q) => $q->where('id_periode', $periodeAktif->id_periode))
            ->first();

        if (!$remunerasi) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hasil perhitungan remunerasi belum tersedia untuk periode ini.',
                'data' => null
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail hasil perhitungan remunerasi berhasil dimuat',
            'data' => [
                'pegawai' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_pegawai' => $pegawai->nama_pegawai,
                    'nip' => $pegawai->nip,
                    'profesi' => $pegawai->profesi,
                    'unit_kerja' => $pegawai->unit_kerja,
                ],
                'periode' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                ],
                'rincian_remunerasi' => [
                    'id_perhitungan' => $remunerasi->id_perhitungan,
                    'total_pelayanan' => (int) $remunerasi->total_pelayanan,
                    'total_pasien' => (int) $remunerasi->total_pasien,
                    'komponen' => [
                        'jasa_rajal' => (float) ($remunerasi->jasa_rajal ?? 0),
                        'jasa_ranap' => (float) ($remunerasi->jasa_ranap ?? 0),
                        'jasa_operasi' => (float) ($remunerasi->jasa_operasi ?? 0),
                        'jasa_anestesi' => (float) ($remunerasi->jasa_anestesi ?? 0),
                        'insentif_eracs' => (float) ($remunerasi->insentif_eracs ?? 0),
                        'jasa_penunjang' => (float) ($remunerasi->jasa_penunjang ?? 0),
                        'jasa_jaga_visite' => (float) ($remunerasi->jasa_jaga_visite ?? 0),
                        'potongan_pengganti' => (float) ($remunerasi->potongan_pengganti ?? 0),
                        'penyesuaian_kepantasan' => (float) ($remunerasi->penyesuaian_kepantasan ?? 0),
                    ],
                    'total_bruto' => (float) $remunerasi->total_bruto,
                    'total_pajak' => (float) $remunerasi->total_pajak,
                    'total_diterima' => (float) $remunerasi->total_diterima,
                    'total_diterima_format' => 'Rp ' . number_format($remunerasi->total_diterima, 0, ',', '.'),
                    'status_verifikasi' => $remunerasi->status_perhitungan,
                    'catatan' => $remunerasi->catatan_penyesuaian,
                    'tanggal_perhitungan' => $remunerasi->tanggal_perhitungan,
                ]
            ]
        ], 200);
    }

    /**
     * Hitung Remunerasi Otomatis (Super Admin)
     * Sesuai Dokumen Sprint 2 Poin 2.2.2 & Formula Pedoman RSD Kalisat
     */
    public function hitung(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $idPeriode = $request->id_periode;
        $periode = PeriodeRemunerasi::find($idPeriode);

        // Ambil seluruh dokter/tenaga medis yang memiliki transaksi tindakan di tabel pelayanan pada periode ini
        $pegawaiList = Pegawai::whereHas('pelayanan', fn($q) => $q->where('id_periode', $idPeriode))->get();

        if ($pegawaiList->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ditemukan data tindakan pelayanan pada periode ini untuk dihitung.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            foreach ($pegawaiList as $p) {
                $pelayananQuery = Pelayanan::where('id_pegawai', $p->id_pegawai)
                    ->where('id_periode', $idPeriode);

                $totalTindakan = (int) (clone $pelayananQuery)->sum('jumlah_tindakan');
                $totalPasien = (int) (clone $pelayananQuery)->sum('jumlah_pasien');

                // 1. Rawat Jalan: 17% dari klaim/tarif
                $jasaRajal = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Rawat Jalan')->sum('jumlah_tindakan') * 100000 * 0.17;

                // 2. Rawat Inap Standar: 7% dari klaim/tarif
                $jasaRanap = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Rawat Inap')->sum('jumlah_tindakan') * 100000 * 0.07;

                // 3. Operasi: 15% dari klaim
                $jasaOperasi = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Operasi')->sum('jumlah_tindakan') * 1000000 * 0.15;

                // 4. Anestesi: 40% dari jasa operator
                $jasaAnestesi = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Anestesi')->sum('jumlah_tindakan') * 1000000 * 0.15 * 0.40;

                // 5. Penunjang Medis (Lab, Rad, Eko)
                $jasaPenunjang = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'like', '%Pelayanan Khusus%')->sum('jumlah_tindakan') * 50000;

                $totalBruto = $jasaRajal + $jasaRanap + $jasaOperasi + $jasaAnestesi + $jasaPenunjang;

                // 6. Penyesuaian Jasa Kepantasan
                $penyesuaianKepantasan = 0;
                if (str_contains(strtolower($p->profesi), 'spesialis') && $totalBruto < 5000000) {
                    $penyesuaianKepantasan = 5000000 - $totalBruto;
                    $totalBruto = 5000000;
                } elseif (str_contains(strtolower($p->profesi), 'gigi') && $totalBruto < 3500000) {
                    $penyesuaianKepantasan = 3500000 - $totalBruto;
                    $totalBruto = 3500000;
                }

                // 7. Pajak Jasa Medis (PPh 21 Flat 5%)
                $pajak = $totalBruto * 0.05;
                $totalDiterima = $totalBruto - $pajak;

                // Simpan atau Perbarui Hasil Perhitungan Remunerasi
                PerhitunganRemunerasi::updateOrCreate(
                    [
                        'id_pegawai' => $p->id_pegawai,
                        'id_periode' => $idPeriode,
                    ],
                    [
                        'total_pelayanan' => $totalTindakan,
                        'total_pasien' => $totalPasien,
                        'jasa_rajal' => $jasaRajal,
                        'jasa_ranap' => $jasaRanap,
                        'jasa_operasi' => $jasaOperasi,
                        'jasa_anestesi' => $jasaAnestesi,
                        'jasa_penunjang' => $jasaPenunjang,
                        'penyesuaian_kepantasan' => $penyesuaianKepantasan,
                        'total_bruto' => $totalBruto,
                        'total_pajak' => $pajak,
                        'total_diterima' => $totalDiterima,
                        'jenis_perhitungan' => 'reguler',
                        'status_perhitungan' => 'belum_diajukan',
                        'tanggal_perhitungan' => now()->toDateString(),
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "Perhitungan remunerasi periode {$periode->nama_periode} berhasil dijalankan untuk {$pegawaiList->count()} tenaga medis.",
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghitung remunerasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mengubah/Menyesuaikan Nominal Remunerasi Pegawai (Fitur Pengganti Reset)
     * Sesuai Dokumen Sprint 2 Poin 2.2.7 & 2.3.2 serta Notulensi Diskusi
     */
    public function penyesuaian(Request $request, $id_pegawai)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'total_diterima_baru' => 'required|numeric|min:0',
            'alasan_perubahan' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->where('id_periode', $request->id_periode)
            ->first();

        if (!$remun) {
            return response()->json(['status' => 'error', 'message' => 'Data perhitungan belum ditemukan.'], 404);
        }

        $nilaiLama = (float) $remun->total_diterima;
        $nilaiBaru = (float) $request->total_diterima_baru;

        DB::beginTransaction();
        try {
            // 1. Catat ke tabel audit riwayat perubahan
            DB::table('riwayat_perubahan_remunerasi')->insert([
                'id_perhitungan' => $remun->id_perhitungan,
                'id_pegawai' => $id_pegawai,
                'nilai_sebelum' => $nilaiLama,
                'nilai_sesudah' => $nilaiBaru,
                'alasan_perubahan' => $request->alasan_perubahan,
                'diubah_oleh' => $request->user()->nama ?? $request->user()->email,
                'waktu_perubahan' => now(),
            ]);

            // 2. Perbarui nilai akhir dan status perhitungan
            $remun->total_diterima = $nilaiBaru;
            $remun->status_perhitungan = 'perubahan_pengajuan';
            $remun->catatan_penyesuaian = $request->alasan_perubahan;
            $remun->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Nilai remunerasi berhasil disesuaikan dan dicatat ke riwayat audit.',
                'data' => [
                    'id_pegawai' => $id_pegawai,
                    'nilai_sebelum' => $nilaiLama,
                    'nilai_sesudah' => $nilaiBaru,
                    'status_verifikasi' => 'perubahan_pengajuan'
                ]
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Mengajukan Hasil Perhitungan untuk Verifikasi Ketua Remunerasi (Super Admin)
     * Sesuai Dokumen Sprint 2 Poin 2.2.4
     */
    public function ajukanVerifikasi(Request $request, $id_pegawai)
    {
        $idPeriode = $request->input('id_periode');
        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->when($idPeriode, fn($q) => $q->where('id_periode', $idPeriode))
            ->first();

        if (!$remun) {
            return response()->json(['status' => 'error', 'message' => 'Data perhitungan belum tersedia.'], 404);
        }

        $remun->status_perhitungan = 'menunggu_verifikasi';
        $remun->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Hasil remunerasi berhasil diajukan untuk verifikasi Ketua Remunerasi.',
            'data' => [
                'id_pegawai' => $id_pegawai,
                'status_verifikasi' => 'menunggu_verifikasi'
            ]
        ], 200);
    }

    /**
     * Memverifikasi & Menyetujui Hasil Perhitungan (Ketua Remunerasi)
     * Sesuai Dokumen Sprint 2 Poin 2.3.4
     */
    public function verifikasi(Request $request, $id_pegawai)
    {
        $idPeriode = $request->input('id_periode');
        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->when($idPeriode, fn($q) => $q->where('id_periode', $idPeriode))
            ->first();

        if (!$remun) {
            return response()->json(['status' => 'error', 'message' => 'Data remunerasi tidak ditemukan.'], 404);
        }

        $remun->status_perhitungan = 'terverifikasi';
        $remun->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Hasil perhitungan remunerasi berhasil diverifikasi dan disetujui.',
            'data' => [
                'id_pegawai' => $id_pegawai,
                'status_verifikasi' => 'terverifikasi'
            ]
        ], 200);
    }

    /**
     * Melihat Riwayat Perubahan/Audit Log Remunerasi
     * Sesuai Dokumen Sprint 2 Poin 2.2.7
     */
    public function riwayatPerubahan($id_pegawai)
    {
        $riwayat = DB::table('riwayat_perubahan_remunerasi')
            ->where('id_pegawai', $id_pegawai)
            ->orderBy('waktu_perubahan', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Riwayat perubahan remunerasi dimuat',
            'data' => $riwayat
        ], 200);
    }
}