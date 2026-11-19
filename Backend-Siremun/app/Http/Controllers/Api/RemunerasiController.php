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
     * Menyesuaikan visibilitas status berdasarkan role (Super Admin vs Ketua Remunerasi)
     */
    public function index(Request $request)
    {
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

        $role = $request->user()->role ?? 'super_admin';

        // Kecualikan akun struktural (super_admin & ketua_remunerasi)
        $query = Pegawai::with(['perhitunganRemunerasi' => function ($q) use ($periodeAktif) {
            $q->where('id_periode', $periodeAktif->id_periode);
        }])->whereDoesntHave('akun', function ($q) {
            $q->whereIn('role', ['super_admin', 'ketua_remunerasi']);
        });

        // Jika role Ketua Remunerasi, hanya tampilkan yang sudah diajukan (menunggu_verifikasi & terverifikasi)
        if ($role === 'ketua_remunerasi') {
            $query->whereHas('perhitunganRemunerasi', function ($q) use ($periodeAktif) {
                $q->where('id_periode', $periodeAktif->id_periode)
                  ->whereIn('status_perhitungan', ['menunggu_verifikasi', 'terverifikasi']);
            });
        }

        if ($request->filled('status_verifikasi')) {
            $status = $request->status_verifikasi;
            $query->whereHas('perhitunganRemunerasi', function ($q) use ($periodeAktif, $status) {
                $q->where('id_periode', $periodeAktif->id_periode)
                  ->where('status_perhitungan', $status);
            });
        }

        $pegawaiList = $query->orderBy('nama_pegawai', 'asc')->get();

        $dataRemunerasi = $pegawaiList->map(function ($pegawai) {
            $remun = $pegawai->perhitunganRemunerasi->first();
            $rawStatus = $remun ? $remun->status_perhitungan : 'belum_diajukan';
            // Normalisasi status legacy perubahan_pengajuan ke belum_diajukan agar sesuai 3 status utama
            $normalizedStatus = ($rawStatus === 'perubahan_pengajuan') ? 'belum_diajukan' : $rawStatus;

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
                    'status_verifikasi' => $normalizedStatus,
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
                'remunerasi_pegawai' => $dataRemunerasi
            ]
        ], 200);
    }

    /**
     * Melihat Status Verifikasi Remunerasi
     * - Super Admin: belum_diajukan, menunggu_verifikasi, terverifikasi
     * - Ketua Remunerasi: menunggu_verifikasi, terverifikasi
     */
    public function statusVerifikasi(Request $request)
    {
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

        $role = $request->user()->role ?? 'super_admin';

        // Ambil seluruh dokter (mengecualikan akun super_admin dan ketua_remunerasi)
        $dokterList = Pegawai::with(['perhitunganRemunerasi' => function ($q) use ($periodeAktif) {
            $q->where('id_periode', $periodeAktif->id_periode);
        }])
        ->whereDoesntHave('akun', function ($q) {
            $q->whereIn('role', ['super_admin', 'ketua_remunerasi']);
        })
        ->orderBy('nama_pegawai', 'asc')
        ->get();

        $daftarStatus = collect();

        foreach ($dokterList as $pegawai) {
            $remun = $pegawai->perhitunganRemunerasi->first();
            $rawStatus = $remun ? $remun->status_perhitungan : 'belum_diajukan';
            $status = ($rawStatus === 'perubahan_pengajuan') ? 'belum_diajukan' : $rawStatus;

            // Jika Ketua Remunerasi, hanya tampilkan status menunggu_verifikasi dan terverifikasi
            if ($role === 'ketua_remunerasi' && !in_array($status, ['menunggu_verifikasi', 'terverifikasi'])) {
                continue;
            }

            $daftarStatus->push([
                'id_perhitungan' => $remun ? $remun->id_perhitungan : null,
                'id_pegawai' => $pegawai->id_pegawai,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'nip' => $pegawai->nip,
                'profesi' => $pegawai->profesi,
                'unit_kerja' => $pegawai->unit_kerja,
                'total_diterima' => $remun ? (float) $remun->total_diterima : 0,
                'total_diterima_format' => 'Rp ' . number_format($remun ? $remun->total_diterima : 0, 0, ',', '.'),
                'status_verifikasi' => $status,
                'catatan_penyesuaian' => $remun ? $remun->catatan_penyesuaian : null,
                'tanggal_perhitungan' => $remun ? $remun->tanggal_perhitungan : null,
            ]);
        }

        // Susun ringkasan counter berdasarkan role yang sedang login
        if ($role === 'ketua_remunerasi') {
            $ringkasan = [
                'total_pegawai' => $daftarStatus->count(),
                'menunggu_verifikasi' => $daftarStatus->where('status_verifikasi', 'menunggu_verifikasi')->count(),
                'terverifikasi' => $daftarStatus->where('status_verifikasi', 'terverifikasi')->count(),
            ];
        } else {
            $ringkasan = [
                'total_pegawai' => $daftarStatus->count(),
                'belum_diajukan' => $daftarStatus->where('status_verifikasi', 'belum_diajukan')->count(),
                'menunggu_verifikasi' => $daftarStatus->where('status_verifikasi', 'menunggu_verifikasi')->count(),
                'terverifikasi' => $daftarStatus->where('status_verifikasi', 'terverifikasi')->count(),
            ];
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data status verifikasi remunerasi berhasil dimuat',
            'data' => [
                'role_akses' => $role,
                'periode' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                ],
                'ringkasan_status' => $ringkasan,
                'daftar_status' => $daftarStatus->values()
            ]
        ], 200);
    }
    /**
     * FITUR: Melihat Riwayat Remunerasi Setiap Periode (Untuk User / Dokter yang Sedang Login)
     * Menampilkan seluruh histori penerimaan remunerasi dokter lintas periode beserta rincian komponennya
     */
    public function riwayatSaya(Request $request)
    {
        $akun = $request->user();

        if (!$akun || !$akun->id_pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil tenaga medis tidak terhubung dengan akun ini.'
            ], 404);
        }

        $pegawai = Pegawai::find($akun->id_pegawai);

        // Ambil seluruh riwayat perhitungan milik pegawai yang login, diurutkan dari periode terbaru
        $riwayatList = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $akun->id_pegawai)
            ->orderBy('id_periode', 'desc')
            ->get();

        $daftarRiwayat = $riwayatList->map(function ($item) {
            $rawStatus = $item->status_perhitungan ?? 'belum_diajukan';
            $status = ($rawStatus === 'perubahan_pengajuan') ? 'belum_diajukan' : $rawStatus;

            return [
                'id_perhitungan' => $item->id_perhitungan,
                'periode' => [
                    'id_periode' => $item->id_periode,
                    'nama_periode' => $item->periode->nama_periode ?? ('Periode #' . $item->id_periode),
                    'tanggal_mulai' => $item->periode->tanggal_mulai ?? null,
                    'tanggal_selesai' => $item->periode->tanggal_selesai ?? null,
                ],
                'total_pelayanan' => (int) $item->total_pelayanan,
                'total_pasien' => (int) $item->total_pasien,
                'komponen' => [
                    'jasa_rajal' => (float) ($item->jasa_rajal ?? 0),
                    'jasa_ranap' => (float) ($item->jasa_ranap ?? 0),
                    'jasa_operasi' => (float) ($item->jasa_operasi ?? 0),
                    'jasa_anestesi' => (float) ($item->jasa_anestesi ?? 0),
                    'insentif_eracs' => (float) ($item->insentif_eracs ?? 0),
                    'jasa_penunjang' => (float) ($item->jasa_penunjang ?? 0),
                    'jasa_jaga_visite' => (float) ($item->jasa_jaga_visite ?? 0),
                    'penyesuaian_kepantasan' => (float) ($item->penyesuaian_kepantasan ?? 0),
                ],
                'total_bruto' => (float) $item->total_bruto,
                'total_pajak' => (float) $item->total_pajak,
                'total_diterima' => (float) $item->total_diterima,
                'total_diterima_format' => 'Rp ' . number_format($item->total_diterima, 0, ',', '.'),
                'status_verifikasi' => $status,
                'catatan' => $item->catatan_penyesuaian,
                'tanggal_perhitungan' => $item->tanggal_perhitungan,
            ];
        });

        $totalAkumulasiDiterima = (float) $riwayatList->where('status_perhitungan', 'terverifikasi')->sum('total_diterima');

        return response()->json([
            'status' => 'success',
            'message' => 'Riwayat remunerasi lintas periode berhasil dimuat.',
            'data' => [
                'pegawai' => [
                    'id_pegawai' => $pegawai->id_pegawai ?? $akun->id_pegawai,
                    'nama_pegawai' => $pegawai->nama_pegawai ?? '-',
                    'nip' => $pegawai->nip ?? '-',
                    'profesi' => $pegawai->profesi ?? '-',
                    'unit_kerja' => $pegawai->unit_kerja ?? '-',
                ],
                'ringkasan' => [
                    'total_periode_tercatat' => $riwayatList->count(),
                    'total_periode_terverifikasi' => $riwayatList->where('status_perhitungan', 'terverifikasi')->count(),
                    'akumulasi_diterima_terverifikasi' => $totalAkumulasiDiterima,
                    'akumulasi_diterima_format' => 'Rp ' . number_format($totalAkumulasiDiterima, 0, ',', '.'),
                ],
                'riwayat_periode' => $daftarRiwayat
            ]
        ], 200);
    }

    /**
     * FITUR: Melihat Rekapitulasi Riwayat Remunerasi Setiap Periode (Super Admin & Ketua Remunerasi)
     * Menampilkan daftar seluruh periode beserta agregasi total dokter dan nominal tiap periode
     */
    public function riwayatSetiapPeriode(Request $request)
    {
        $role = $request->user()->role ?? 'super_admin';
        $periodeList = PeriodeRemunerasi::orderBy('id_periode', 'desc')->get();

        $rekapPeriode = $periodeList->map(function ($periode) use ($role) {
            $query = PerhitunganRemunerasi::where('id_periode', $periode->id_periode)
                ->whereHas('pegawai', function ($q) {
                    $q->whereDoesntHave('akun', function ($sub) {
                        $sub->whereIn('role', ['super_admin', 'ketua_remunerasi']);
                    });
                });

            // Jika Ketua Remunerasi, hanya hitung yang sudah masuk tahap verifikasi
            if ($role === 'ketua_remunerasi') {
                $query->whereIn('status_perhitungan', ['menunggu_verifikasi', 'terverifikasi']);
            }

            $dataPeriode = $query->get();

            $totalBruto = (float) $dataPeriode->sum('total_bruto');
            $totalPajak = (float) $dataPeriode->sum('total_pajak');
            $totalDiterima = (float) $dataPeriode->sum('total_diterima');

            return [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'tanggal_mulai' => $periode->tanggal_mulai ?? null,
                'tanggal_selesai' => $periode->tanggal_selesai ?? null,
                'status_periode' => $periode->status ?? 'aktif',
                'jumlah_dokter_terhitung' => $dataPeriode->count(),
                'jumlah_terverifikasi' => $dataPeriode->where('status_perhitungan', 'terverifikasi')->count(),
                'jumlah_menunggu_verifikasi' => $dataPeriode->where('status_perhitungan', 'menunggu_verifikasi')->count(),
                'total_bruto' => $totalBruto,
                'total_pajak' => $totalPajak,
                'total_diterima' => $totalDiterima,
                'total_diterima_format' => 'Rp ' . number_format($totalDiterima, 0, ',', '.'),
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Rekapitulasi riwayat remunerasi setiap periode berhasil dimuat.',
            'data' => $rekapPeriode
        ], 200);
    }

    /**
     * FITUR: Riwayat Perubahan Remunerasi (Audit Trail)
     * Sesuai Dokumen SRS Poin 2.2.7 (Super Admin) & Poin 2.3.2 (Ketua Remunerasi)
     * Mendukung pemantauan log audit seluruh pegawai atau spesifik 1 pegawai
     */
    public function riwayatPerubahan(Request $request, $id_pegawai = null)
    {
        $idPeriode = $request->query('id_periode');

        $query = DB::table('riwayat_perubahan_remunerasi')
            ->join('pegawai', 'riwayat_perubahan_remunerasi.id_pegawai', '=', 'pegawai.id_pegawai')
            ->join('perhitungan_remunerasi', 'riwayat_perubahan_remunerasi.id_perhitungan', '=', 'perhitungan_remunerasi.id_perhitungan')
            ->select(
                'riwayat_perubahan_remunerasi.id_riwayat',
                'riwayat_perubahan_remunerasi.id_perhitungan',
                'riwayat_perubahan_remunerasi.id_pegawai',
                'pegawai.nama_pegawai',
                'pegawai.nip',
                'pegawai.profesi',
                'pegawai.unit_kerja',
                'perhitungan_remunerasi.id_periode',
                'riwayat_perubahan_remunerasi.nilai_sebelum',
                'riwayat_perubahan_remunerasi.nilai_sesudah',
                'riwayat_perubahan_remunerasi.alasan_perubahan',
                'riwayat_perubahan_remunerasi.diubah_oleh',
                'riwayat_perubahan_remunerasi.waktu_perubahan'
            )
            ->orderBy('riwayat_perubahan_remunerasi.waktu_perubahan', 'desc');

        if ($id_pegawai) {
            $query->where('riwayat_perubahan_remunerasi.id_pegawai', $id_pegawai);
        }

        if ($idPeriode) {
            $query->where('perhitungan_remunerasi.id_periode', $idPeriode);
        }

        $riwayat = $query->get()->map(function ($item) {
            $selisih = (float) $item->nilai_sesudah - (float) $item->nilai_sebelum;

            return [
                'id_riwayat' => $item->id_riwayat,
                'id_perhitungan' => $item->id_perhitungan,
                'id_pegawai' => $item->id_pegawai,
                'nama_pegawai' => $item->nama_pegawai,
                'nip' => $item->nip,
                'profesi' => $item->profesi,
                'unit_kerja' => $item->unit_kerja,
                'nilai_sebelum' => (float) $item->nilai_sebelum,
                'nilai_sebelum_format' => 'Rp ' . number_format($item->nilai_sebelum, 0, ',', '.'),
                'nilai_sesudah' => (float) $item->nilai_sesudah,
                'nilai_sesudah_format' => 'Rp ' . number_format($item->nilai_sesudah, 0, ',', '.'),
                'selisih' => $selisih,
                'selisih_format' => ($selisih >= 0 ? '+' : '-') . 'Rp ' . number_format(abs($selisih), 0, ',', '.'),
                'alasan_perubahan' => $item->alasan_perubahan,
                'diubah_oleh' => $item->diubah_oleh,
                'waktu_perubahan' => $item->waktu_perubahan,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data riwayat perubahan remunerasi berhasil dimuat',
            'data' => $riwayat
        ], 200);
    }

    /**
     * Menampilkan detail komponen remunerasi satu tenaga medis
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
            return response()->json(['status' => 'error', 'message' => 'Data pegawai tidak ditemukan.'], 404);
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
                $pelayananQuery = Pelayanan::where('id_pegawai', $p->id_pegawai)->where('id_periode', $idPeriode);

                $totalTindakan = (int) (clone $pelayananQuery)->sum('jumlah_tindakan');
                $totalPasien = (int) (clone $pelayananQuery)->sum('jumlah_pasien');

                $jasaRajal = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Rawat Jalan')->sum('jumlah_tindakan') * 100000 * 0.17;
                $jasaRanap = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Rawat Inap')->sum('jumlah_tindakan') * 100000 * 0.07;
                $jasaOperasi = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Operasi')->sum('jumlah_tindakan') * 1000000 * 0.15;
                $jasaAnestesi = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'Anestesi')->sum('jumlah_tindakan') * 1000000 * 0.15 * 0.40;
                $jasaPenunjang = (float) (clone $pelayananQuery)->where('jenis_tindakan', 'like', '%Pelayanan Khusus%')->sum('jumlah_tindakan') * 50000;

                $totalBruto = $jasaRajal + $jasaRanap + $jasaOperasi + $jasaAnestesi + $jasaPenunjang;

                $penyesuaianKepantasan = 0;
                if (str_contains(strtolower($p->profesi), 'spesialis') && $totalBruto < 5000000) {
                    $penyesuaianKepantasan = 5000000 - $totalBruto;
                    $totalBruto = 5000000;
                } elseif (str_contains(strtolower($p->profesi), 'gigi') && $totalBruto < 3500000) {
                    $penyesuaianKepantasan = 3500000 - $totalBruto;
                    $totalBruto = 3500000;
                }

                $pajak = $totalBruto * 0.05;
                $totalDiterima = $totalBruto - $pajak;

                PerhitunganRemunerasi::updateOrCreate(
                    ['id_pegawai' => $p->id_pegawai, 'id_periode' => $idPeriode],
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
            return response()->json(['status' => 'error', 'message' => 'Gagal menghitung remunerasi: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Mengajukan Hasil Perhitungan untuk Verifikasi Ketua Remunerasi (Super Admin)
     */
    public function ajukanVerifikasi(Request $request, $id_pegawai)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->where('id_periode', $request->id_periode)
            ->first();

        if (!$remun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data perhitungan remunerasi pegawai ini belum ditemukan pada periode yang dipilih.'
            ], 404);
        }

        if ($remun->status_perhitungan === 'terverifikasi') {
            return response()->json([
                'status' => 'error',
                'message' => 'Remunerasi ini sudah berstatus terverifikasi dan tidak dapat diajukan ulang.'
            ], 422);
        }

        $remun->update([
            'status_perhitungan' => 'menunggu_verifikasi'
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Hasil perhitungan remunerasi berhasil dikirimkan ke Ketua Remunerasi untuk diverifikasi.',
            'data' => [
                'id_pegawai' => $id_pegawai,
                'id_periode' => $request->id_periode,
                'status_verifikasi' => 'menunggu_verifikasi'
            ]
        ], 200);
    }

    /**
     * Mengirim Seluruh Hasil Perhitungan Periode Terpilih ke Ketua Remunerasi (Bulk Submit)
     */
    public function kirimSemuaVerifikasi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $updatedCount = PerhitunganRemunerasi::where('id_periode', $request->id_periode)
            ->whereIn('status_perhitungan', ['belum_diajukan', 'perubahan_pengajuan'])
            ->update(['status_perhitungan' => 'menunggu_verifikasi']);

        if ($updatedCount === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data remunerasi yang siap dikirim (seluruh data mungkin sudah menunggu verifikasi atau terverifikasi).'
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Sebanyak {$updatedCount} hasil perhitungan remunerasi berhasil dikirim ke Ketua Remunerasi.",
            'data' => [
                'id_periode' => $request->id_periode,
                'total_dikirim' => $updatedCount
            ]
        ], 200);
    }

    /**
     * Reset / Mengubah Nominal Remunerasi Pegawai (Fitur Audit Trail)
     * - Jika dieksekusi Ketua Remunerasi: status tetap 'menunggu_verifikasi'
     * - Jika dieksekusi Super Admin: status kembali ke 'belum_diajukan'
     */
    public function resetPerhitungan(Request $request, $id_pegawai)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'total_diterima_baru' => 'required|numeric|min:0',
            'alasan_perubahan' => 'required|string|min:5|max:500',
        ], [
            'total_diterima_baru.required' => 'Nominal total akhir baru (atau 0 untuk reset) wajib diisi.',
            'alasan_perubahan.required' => 'Alasan reset/perubahan perhitungan wajib disertakan sebagai audit pimpinan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->where('id_periode', $request->id_periode)
            ->first();

        if (!$remun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data perhitungan pegawai tidak ditemukan.'
            ], 404);
        }

        $nilaiLama = (float) $remun->total_diterima;
        $nilaiBaru = (float) $request->total_diterima_baru;
        $role = $request->user()->role ?? 'super_admin';

        // Tentukan status setelah reset berdasarkan role yang mengeksekusi
        $statusSetelahReset = ($role === 'ketua_remunerasi') 
            ? 'menunggu_verifikasi' 
            : 'belum_diajukan';

        DB::beginTransaction();
        try {
            DB::table('riwayat_perubahan_remunerasi')->insert([
                'id_perhitungan' => $remun->id_perhitungan,
                'id_pegawai' => $id_pegawai,
                'nilai_sebelum' => $nilaiLama,
                'nilai_sesudah' => $nilaiBaru,
                'alasan_perubahan' => $request->alasan_perubahan,
                'diubah_oleh' => $request->user()->nama ?? $request->user()->email ?? $role,
                'waktu_perubahan' => now(),
            ]);

            $remun->total_diterima = $nilaiBaru;
            $remun->status_perhitungan = $statusSetelahReset;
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
                    'status_verifikasi' => $statusSetelahReset
                ]
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Alias penyesuaian (backward compatibility)
     */
    public function penyesuaian(Request $request, $id_pegawai)
    {
        return $this->resetPerhitungan($request, $id_pegawai);
    }

    /**
     * Memverifikasi & Menyetujui Hasil Perhitungan 1 Pegawai (Ketua Remunerasi)
     * Ditambahkan: Dukungan input catatan opsional dari Ketua Remunerasi
     */
    public function verifikasi(Request $request, $id_pegawai)
    {
        $idPeriode = $request->input('id_periode');
        $catatan = $request->input('catatan'); // Catatan apresiasi / persetujuan

        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->when($idPeriode, fn($q) => $q->where('id_periode', $idPeriode))
            ->first();

        if (!$remun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data remunerasi pegawai tidak ditemukan pada periode ini.'
            ], 404);
        }

        $remun->status_perhitungan = 'terverifikasi';
        if ($catatan) {
            $remun->catatan_penyesuaian = $catatan;
        }
        $remun->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Hasil perhitungan remunerasi berhasil diverifikasi dan disetujui.',
            'data' => [
                'id_pegawai' => $id_pegawai,
                'status_verifikasi' => 'terverifikasi',
                'catatan' => $remun->catatan_penyesuaian
            ]
        ], 200);
    }

    /**
     * Menolak / Mengembalikan Pengajuan Remunerasi untuk Direvisi (Ketua Remunerasi)
     * Status dikembalikan ke 'belum_diajukan' dengan catatan wajib perbaikan
     */
    public function tolakVerifikasi(Request $request, $id_pegawai)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'catatan_revisi' => 'required|string|min:5|max:500',
        ], [
            'catatan_revisi.required' => 'Catatan alasan revisi wajib diisi agar Super Admin mengetahui bagian yang perlu diperbaiki.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->where('id_periode', $request->id_periode)
            ->first();

        if (!$remun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data remunerasi pegawai tidak ditemukan.'
            ], 404);
        }

        // Kembalikan status ke belum_diajukan dan sematkan catatan revisi
        $remun->status_perhitungan = 'belum_diajukan';
        $remun->catatan_penyesuaian = "[Catatan Revisi Ketua]: " . $request->catatan_revisi;
        $remun->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Pengajuan remunerasi dikembalikan ke Super Admin untuk direvisi.',
            'data' => [
                'id_pegawai' => $id_pegawai,
                'status_verifikasi' => 'belum_diajukan',
                'catatan_revisi' => $remun->catatan_penyesuaian
            ]
        ], 200);
    }

    /**
     * Verifikasi Semua Hasil Perhitungan Periode Terpilih Sekaligus (Bulk Verify)
     * Akses: Ketua Remunerasi
     */
    public function verifikasiSemua(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'catatan' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $query = PerhitunganRemunerasi::where('id_periode', $request->id_periode)
            ->whereIn('status_perhitungan', ['menunggu_verifikasi', 'perubahan_pengajuan']);

        $totalData = $query->count();

        if ($totalData === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data remunerasi yang berstatus menunggu verifikasi pada periode ini.'
            ], 422);
        }

        $updateData = ['status_perhitungan' => 'terverifikasi'];
        if ($request->filled('catatan')) {
            $updateData['catatan_penyesuaian'] = $request->catatan;
        }

        $query->update($updateData);

        return response()->json([
            'status' => 'success',
            'message' => "Sebanyak {$totalData} data perhitungan remunerasi berhasil diverifikasi sekaligus.",
            'data' => [
                'id_periode' => $request->id_periode,
                'total_terverifikasi' => $totalData
            ]
        ], 200);
    }
}
