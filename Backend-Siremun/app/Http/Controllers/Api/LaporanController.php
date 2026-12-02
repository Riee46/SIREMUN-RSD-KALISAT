<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LaporanController extends Controller
{
    /**
     * Pastikan direktori kerja DomPDF tersedia agar tidak memicu error 500
     */
    private function ensureDompdfDirectories(): void
    {
        $fontDir = storage_path('fonts');
        if (!is_dir($fontDir)) {
            @mkdir($fontDir, 0775, true);
        }
    }

    /**
     * Konversi input bulan (angka 1-12 atau nama bulan Indonesia/Inggris) menjadi integer 1-12
     */
    private function parseBulan($bulan): ?int
    {
        if ($bulan === null || $bulan === '') {
            return null;
        }

        if (is_numeric($bulan)) {
            $num = (int) $bulan;
            return ($num >= 1 && $num <= 12) ? $num : null;
        }

        $map = [
            'januari' => 1, 'january' => 1, 'jan' => 1,
            'februari' => 2, 'february' => 2, 'feb' => 2,
            'maret' => 3, 'march' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'june' => 6, 'jun' => 6,
            'juli' => 7, 'july' => 7, 'jul' => 7,
            'agustus' => 8, 'august' => 8, 'agu' => 8, 'aug' => 8,
            'september' => 9, 'sep' => 9, 'sept' => 9,
            'oktober' => 10, 'october' => 10, 'okt' => 10, 'oct' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'december' => 12, 'des' => 12, 'dec' => 12,
        ];

        $key = strtolower(trim((string) $bulan));
        return $map[$key] ?? null;
    }

    /**
     * Query builder bersama untuk Laporan Remunerasi Terverifikasi
     * Mendukung parameter opsional: id_periode, tahun, bulan, rentang, profesi, dan search
     */
    private function buildLaporanQuery(Request $request)
    {
        $idPeriode = $request->query('id_periode');
        $tahun = $request->query('tahun');
        $bulan = $request->query('bulan');
        $rentang = $request->query('rentang');
        $tanggalMulai = $request->query('tanggal_mulai') ?? $request->query('start_date');
        $tanggalSelesai = $request->query('tanggal_selesai') ?? $request->query('end_date');
        $profesi = $request->query('profesi');
        $search = $request->query('search');

        $query = PerhitunganRemunerasi::with(['pegawai', 'periode'])
            ->where('status_perhitungan', 'terverifikasi');

        if (!empty($idPeriode) && !in_array(strtolower((string) $idPeriode), ['semua', 'all'], true)) {
            $query->where('id_periode', $idPeriode);
        }

        if (!empty($tahun) && !in_array(strtolower((string) $tahun), ['semua', 'all'], true)) {
            $query->whereHas('periode', function ($q) use ($tahun) {
                $q->whereYear('tanggal_mulai', $tahun)
                  ->orWhere('nama_periode', 'like', "%{$tahun}%");
            });
        }

        if (!empty($bulan) && !in_array(strtolower((string) $bulan), ['semua', 'all'], true)) {
            $bulanInt = $this->parseBulan($bulan);
            if ($bulanInt !== null) {
                $query->whereHas('periode', function ($q) use ($bulanInt) {
                    $q->whereMonth('tanggal_mulai', $bulanInt);
                });
            } else {
                $query->whereHas('periode', function ($q) use ($bulan) {
                    $q->where('nama_periode', 'like', "%{$bulan}%");
                });
            }
        }

        if (!empty($tanggalMulai)) {
            $query->whereHas('periode', function ($q) use ($tanggalMulai) {
                $q->whereDate('tanggal_mulai', '>=', $tanggalMulai);
            });
        }

        if (!empty($tanggalSelesai)) {
            $query->whereHas('periode', function ($q) use ($tanggalSelesai) {
                $q->whereDate('tanggal_selesai', '<=', $tanggalSelesai);
            });
        }

        if (!empty($rentang) && !in_array(strtolower(trim((string) $rentang)), ['semua', 'all', 'semua_periode'], true)) {
            $rentangNorm = strtolower(trim((string) $rentang));

            if (preg_match_all('/\d{4}-\d{2}-\d{2}/', $rentangNorm, $dateMatches) && count($dateMatches[0]) >= 2) {
                $start = $dateMatches[0][0];
                $end = $dateMatches[0][1];
                $query->whereHas('periode', function ($q) use ($start, $end) {
                    $q->whereDate('tanggal_mulai', '>=', $start)
                      ->whereDate('tanggal_mulai', '<=', $end);
                });
            } elseif (preg_match_all('/\d{4}-\d{2}/', $rentangNorm, $monthMatches) && count($monthMatches[0]) >= 2) {
                $start = $monthMatches[0][0] . '-01';
                $end = $monthMatches[0][1] . '-31';
                $query->whereHas('periode', function ($q) use ($start, $end) {
                    $q->whereDate('tanggal_mulai', '>=', $start)
                      ->whereDate('tanggal_mulai', '<=', $end);
                });
            } elseif ($rentangNorm === 'bulan_ini') {
                $query->whereHas('periode', function ($q) {
                    $q->whereYear('tanggal_mulai', now()->year)
                      ->whereMonth('tanggal_mulai', now()->month);
                });
            } elseif ($rentangNorm === 'tahun_ini') {
                $query->whereHas('periode', function ($q) {
                    $q->whereYear('tanggal_mulai', now()->year);
                });
            } else {
                $monthsMap = [
                    '1_bulan' => 1, '1 bulan' => 1, '1_bulan_terakhir' => 1,
                    '3_bulan' => 3, '3 bulan' => 3, '3_bulan_terakhir' => 3, 'triwulan' => 3,
                    '6_bulan' => 6, '6 bulan' => 6, '6_bulan_terakhir' => 6, 'semester' => 6,
                    '12_bulan' => 12, '12 bulan' => 12, '1_tahun' => 12, '1 tahun' => 12, 'tahunan' => 12,
                ];
                $months = $monthsMap[$rentangNorm] ?? (is_numeric($rentangNorm) ? (int) $rentangNorm : null);

                if ($months !== null && $months > 0) {
                    $cutoff = now()->subMonths($months)->startOfMonth()->toDateString();
                    $query->whereHas('periode', function ($q) use ($cutoff) {
                        $q->whereDate('tanggal_mulai', '>=', $cutoff);
                    });
                }
            }
        }

        if (!empty($profesi) && !in_array(strtolower(trim((string) $profesi)), ['semua', 'all', 'semua profesi'], true)) {
            $query->whereHas('pegawai', function ($q) use ($profesi) {
                $q->where('profesi', $profesi);
            });
        }

        if (!empty($search)) {
            $query->where(function ($outer) use ($search) {
                $outer->whereHas('pegawai', function ($q) use ($search) {
                    $q->where('nama_pegawai', 'like', "%{$search}%")
                      ->orWhere('nip', 'like', "%{$search}%")
                      ->orWhere('nik', 'like', "%{$search}%")
                      ->orWhere('profesi', 'like', "%{$search}%");
                })->orWhereHas('periode', function ($q) use ($search) {
                    $q->where('nama_periode', 'like', "%{$search}%");
                });
            });
        }

        return $query;
    }

    /**
     * Endpoint 1: GET /api/laporan/remunerasi
     * Menampilkan ringkasan & rincian laporan remunerasi terverifikasi (Super Admin & Ketua Remunerasi)
     */
    public function index(Request $request)
    {
        $records = $this->buildLaporanQuery($request)
            ->orderBy('id_periode', 'desc')
            ->get();

        $profesiOptions = Pegawai::whereNotNull('profesi')
            ->where('profesi', '!=', '')
            ->distinct()
            ->orderBy('profesi', 'asc')
            ->pluck('profesi')
            ->values();

        $periodeOptions = PeriodeRemunerasi::orderBy('tanggal_mulai', 'desc')
            ->get(['id_periode', 'nama_periode', 'tanggal_mulai', 'tanggal_selesai']);

        $tahunOptions = $periodeOptions
            ->map(fn($p) => !empty($p->tanggal_mulai) ? (string) date('Y', strtotime($p->tanggal_mulai)) : null)
            ->filter()
            ->unique()
            ->values();

        if ($records->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'is_empty' => true,
                'message' => 'Data Remunerasi Tidak Ditemukan!',
                'data' => [
                    'ringkasan' => [
                        'jumlah_tenaga_medis' => 0,
                        'total_data' => 0,
                        'total_bruto' => 0,
                        'total_bruto_format' => 'Rp 0',
                        'total_pajak' => 0,
                        'total_pajak_format' => 'Rp 0',
                        'total_diterima' => 0,
                        'total_diterima_format' => 'Rp 0',
                    ],
                    'filter_options' => [
                        'profesi' => $profesiOptions,
                        'periode' => $periodeOptions,
                        'tahun' => $tahunOptions,
                    ],
                    'list_profesi' => $profesiOptions,
                    'rincian' => [],
                ],
            ], 200);
        }

        $totalBruto = (float) $records->sum('total_bruto');
        $totalPajak = (float) $records->sum('total_pajak');
        $totalDiterima = (float) $records->sum('total_diterima');

        $daftarRincian = $records->map(function ($item) {
            return [
                'id_perhitungan' => $item->id_perhitungan,
                'id_periode' => $item->id_periode,
                'nama_periode' => $item->periode->nama_periode ?? ('Periode #' . $item->id_periode),
                'id_pegawai' => $item->id_pegawai,
                'nama_pegawai' => $item->pegawai->nama_pegawai ?? '-',
                'nip' => $item->pegawai->nip ?? '-',
                'nik' => $item->pegawai->nik ?? '-',
                'profesi' => $item->pegawai->profesi ?? '-',
                'unit_kerja' => $item->pegawai->unit_kerja ?? '-',
                'jasa_rajal' => (float) ($item->jasa_rajal ?? 0),
                'jasa_ranap' => (float) ($item->jasa_ranap ?? 0),
                'jasa_operasi' => (float) ($item->jasa_operasi ?? 0),
                'jasa_anestesi' => (float) ($item->jasa_anestesi ?? 0),
                'insentif_eracs' => (float) ($item->insentif_eracs ?? 0),
                'jasa_igd' => (float) ($item->jasa_igd ?? $item->jasa_jaga_visite ?? 0),
                'jasa_penunjang' => (float) ($item->jasa_penunjang ?? 0),
                'penyesuaian_kepantasan' => (float) ($item->penyesuaian_kepantasan ?? 0),
                'total_bruto' => (float) $item->total_bruto,
                'total_bruto_format' => 'Rp ' . number_format((float) $item->total_bruto, 0, ',', '.'),
                'total_pajak' => (float) $item->total_pajak,
                'total_pajak_format' => 'Rp ' . number_format((float) $item->total_pajak, 0, ',', '.'),
                'total_diterima' => (float) $item->total_diterima,
                'total_diterima_format' => 'Rp ' . number_format((float) $item->total_diterima, 0, ',', '.'),
                'status_perhitungan' => $item->status_perhitungan,
                'tanggal_perhitungan' => $item->tanggal_perhitungan,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'is_empty' => false,
            'message' => 'Laporan remunerasi terverifikasi berhasil dimuat.',
            'data' => [
                'ringkasan' => [
                    'jumlah_tenaga_medis' => $records->pluck('id_pegawai')->unique()->count(),
                    'total_data' => $records->count(),
                    'total_bruto' => $totalBruto,
                    'total_bruto_format' => 'Rp ' . number_format($totalBruto, 0, ',', '.'),
                    'total_pajak' => $totalPajak,
                    'total_pajak_format' => 'Rp ' . number_format($totalPajak, 0, ',', '.'),
                    'total_diterima' => $totalDiterima,
                    'total_diterima_format' => 'Rp ' . number_format($totalDiterima, 0, ',', '.'),
                ],
                'filter_options' => [
                    'profesi' => $profesiOptions,
                    'periode' => $periodeOptions,
                    'tahun' => $tahunOptions,
                ],
                'list_profesi' => $profesiOptions,
                'rincian' => $daftarRincian,
            ],
        ], 200);
    }

    /**
     * Endpoint 2: GET /api/laporan/remunerasi/export-pdf
     * Mengunduh laporan resmi RSD Kalisat dalam format PDF terproteksi password
     */
    public function exportPdf(Request $request)
    {
        try {
            $this->ensureDompdfDirectories();

            $records = $this->buildLaporanQuery($request)
                ->orderBy('id_periode', 'desc')
                ->get();

            $user = $request->user();
            $password = (string) ($request->query('password') ?: ($user?->nik ?: 'SIREMUN2026'));

            $periodeLabel = 'Semua Periode';
            if ($request->filled('id_periode') && !in_array(strtolower((string) $request->query('id_periode')), ['semua', 'all'], true)) {
                $periodeObj = PeriodeRemunerasi::find($request->query('id_periode'));
                if ($periodeObj) {
                    $periodeLabel = $periodeObj->nama_periode;
                }
            } elseif ($request->filled('rentang') && !in_array(strtolower((string) $request->query('rentang')), ['semua', 'all'], true)) {
                $periodeLabel = 'Rentang: ' . $request->query('rentang');
            } elseif ($request->filled('bulan') || $request->filled('tahun')) {
                $periodeLabel = trim(($request->query('bulan') ? 'Bulan ' . $request->query('bulan') . ' ' : '') . ($request->query('tahun') ?? ''));
            }

            $pdf = Pdf::loadView('pdf.laporan_remunerasi', [
                'records' => $records,
                'periodeLabel' => $periodeLabel,
                'profesiFilter' => $request->query('profesi') ?: 'Semua Profesi',
                'totalBruto' => (float) $records->sum('total_bruto'),
                'totalPajak' => (float) $records->sum('total_pajak'),
                'totalDiterima' => (float) $records->sum('total_diterima'),
                'dicetakOleh' => $user?->nama ?? ($user?->pegawai?->nama_pegawai ?? 'Administrator'),
                'tanggalCetak' => now()->format('d-m-Y H:i'),
            ])->setPaper('a4', 'landscape');

            if ($password !== '') {
                $pdf->setEncryption($password, $password, ['print', 'copy']);
            }

            $filename = 'Laporan_Remunerasi_RSD_Kalisat_' . now()->format('Ymd_His') . '.pdf';

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'X-PDF-Password' => $password,
                'Access-Control-Expose-Headers' => 'Content-Disposition, X-PDF-Password',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal generate PDF Laporan Remunerasi: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat dokumen PDF Laporan Remunerasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper mengambil data slip gaji 1 pegawai pada periode atau id_perhitungan tertentu
     */
    private function resolveSlipGajiData(Request $request, $id_periode)
    {
        $akun = $request->user();
        $role = $akun->role ?? 'user';

        if ($role === 'user') {
            $idPegawai = $akun->id_pegawai;
            if (empty($idPegawai) && !empty($akun->nik)) {
                $pegawaiByNik = Pegawai::where('nik', $akun->nik)->first();
                if ($pegawaiByNik) {
                    $idPegawai = $pegawaiByNik->id_pegawai;
                    $akun->id_pegawai = $idPegawai;
                    $akun->save();
                }
            }
            if (empty($idPegawai) && !empty($akun->nip)) {
                $pegawaiByNip = Pegawai::where('nip', $akun->nip)->first();
                if ($pegawaiByNip) {
                    $idPegawai = $pegawaiByNip->id_pegawai;
                    $akun->id_pegawai = $idPegawai;
                    $akun->save();
                }
            }
        } else {
            $idPegawai = $request->query('id_pegawai');

            if (empty($idPegawai) && $request->filled('nik')) {
                $idPegawai = Pegawai::where('nik', $request->query('nik'))->value('id_pegawai');
            }

            if (empty($idPegawai)) {
                $byPerhitungan = PerhitunganRemunerasi::where('id_perhitungan', $id_periode)
                    ->where('status_perhitungan', 'terverifikasi')
                    ->first();
                if ($byPerhitungan) {
                    $idPegawai = $byPerhitungan->id_pegawai;
                }
            }

            if (empty($idPegawai)) {
                $idPegawai = $akun->id_pegawai;
            }
        }

        if (empty($idPegawai)) {
            return [
                'error' => response()->json([
                    'status' => 'error',
                    'message' => ($role === 'user')
                        ? 'Akun Anda belum tertaut ke data tenaga medis.'
                        : 'Parameter id_pegawai wajib disertakan.'
                ], 422)
            ];
        }

        $pegawai = Pegawai::with('akun')
            ->where('id_pegawai', $idPegawai)
            ->orWhere('nik', $idPegawai)
            ->orWhere('nip', $idPegawai)
            ->first();

        if (!$pegawai) {
            return [
                'error' => response()->json([
                    'status' => 'error',
                    'message' => 'Data tenaga medis tidak ditemukan.'
                ], 404)
            ];
        }

        $remun = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->where('id_periode', $id_periode)
            ->where('status_perhitungan', 'terverifikasi')
            ->first();

        if (!$remun) {
            $remun = PerhitunganRemunerasi::with('periode')
                ->where('id_pegawai', $pegawai->id_pegawai)
                ->where('id_perhitungan', $id_periode)
                ->where('status_perhitungan', 'terverifikasi')
                ->first();
        }

        if (!$remun) {
            return [
                'error' => response()->json([
                    'status' => 'error',
                    'message' => 'Slip gaji tidak ditemukan atau remunerasi pada periode ini belum terverifikasi.'
                ], 404)
            ];
        }

        $excelDetails = DB::table('import_remunerasi_details')
            ->where('id_periode', $remun->id_periode)
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->get();

        return [
            'pegawai' => $pegawai,
            'remun' => $remun,
            'excelDetails' => $excelDetails,
        ];
    }

    /**
     * Endpoint 3: GET /api/remunerasi/slip-gaji/{id_periode}
     * Mengembalikan data JSON lengkap slip gaji periode yang sudah terverifikasi (UC26)
     */
    public function slipGaji(Request $request, $id_periode)
    {
        $resolved = $this->resolveSlipGajiData($request, $id_periode);
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        $pegawai = $resolved['pegawai'];
        $remun = $resolved['remun'];
        $excelDetails = $resolved['excelDetails'];

        return response()->json([
            'status' => 'success',
            'message' => 'Data slip gaji berhasil dimuat.',
            'data' => [
                'id_perhitungan' => $remun->id_perhitungan,
                'periode' => [
                    'id_periode' => $remun->id_periode,
                    'nama_periode' => $remun->periode->nama_periode ?? ('Periode #' . $remun->id_periode),
                    'tanggal_mulai' => $remun->periode->tanggal_mulai ?? null,
                    'tanggal_selesai' => $remun->periode->tanggal_selesai ?? null,
                ],
                'pegawai' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_pegawai' => $pegawai->nama_pegawai,
                    'nik' => $pegawai->nik,
                    'nip' => $pegawai->nip,
                    'profesi' => $pegawai->profesi,
                    'jabatan' => $pegawai->jabatan,
                    'unit_kerja' => $pegawai->unit_kerja,
                ],
                'data_excel' => [
                    'rj_umum' => (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa'),
                    'ri_umum' => (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa'),
                    'ri_bpjs' => (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa'),
                    'rj_bpjs' => (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa'),
                    'raber_icu' => (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa'),
                    'raber' => (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa'),
                    'operasi_ok' => (float) max(0, ($remun->jasa_operasi ?? 0) - ($remun->jasa_operasi_mata ?? 0)),
                ],
                'komponen_pendapatan' => [
                    'jasa_rajal' => (float) ($remun->jasa_rajal ?? 0),
                    'jasa_ranap' => (float) ($remun->jasa_ranap ?? 0),
                    'jasa_operasi' => (float) ($remun->jasa_operasi ?? 0),
                    'jasa_anestesi' => (float) ($remun->jasa_anestesi ?? 0),
                    'insentif_eracs' => (float) ($remun->insentif_eracs ?? 0),
                    'jasa_igd' => (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0),
                    'jasa_radiologi_xray' => (float) ($remun->jasa_radiologi_xray ?? 0),
                    'jasa_radiologi_usg' => (float) ($remun->jasa_radiologi_usg ?? 0),
                    'jasa_patologi_klinik' => (float) ($remun->jasa_patologi_klinik ?? 0),
                    'jasa_ekokardiografi' => (float) ($remun->jasa_ekokardiografi ?? 0),
                    'jasa_operasi_mata' => (float) ($remun->jasa_operasi_mata ?? 0),
                    'jasa_penunjang' => (float) ($remun->jasa_penunjang ?? 0),
                    'potongan_pengganti' => (float) ($remun->potongan_pengganti ?? 0),
                    'pengurangan_jasa_pelayanan' => (float) ($remun->potongan_pengganti ?? 0),
                    'penyesuaian_kepantasan' => (float) ($remun->penyesuaian_kepantasan ?? 0),
                ],
                'ringkasan' => [
                    'total_pelayanan' => (int) ($remun->total_pelayanan ?? 0),
                    'total_pasien' => (int) ($remun->total_pasien ?? 0),
                    'total_bruto' => (float) $remun->total_bruto,
                    'total_bruto_format' => 'Rp ' . number_format((float) $remun->total_bruto, 0, ',', '.'),
                    'total_pajak' => (float) $remun->total_pajak,
                    'total_pajak_format' => 'Rp ' . number_format((float) $remun->total_pajak, 0, ',', '.'),
                    'total_diterima' => (float) $remun->total_diterima,
                    'total_diterima_format' => 'Rp ' . number_format((float) $remun->total_diterima, 0, ',', '.'),
                    'status_perhitungan' => $remun->status_perhitungan,
                    'catatan_penyesuaian' => $remun->catatan_penyesuaian,
                    'tanggal_perhitungan' => $remun->tanggal_perhitungan,
                ],
            ],
        ], 200);
    }

    /**
     * Endpoint 4: GET /api/remunerasi/slip-gaji/{id_periode}/download
     * Mengunduh slip gaji PDF terproteksi password menggunakan NIK pegawai bersangkutan (UC27)
     */
    public function downloadSlipGaji(Request $request, $id_periode)
    {
        $resolved = $this->resolveSlipGajiData($request, $id_periode);
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        try {
            $this->ensureDompdfDirectories();

            $pegawai = $resolved['pegawai'];
            $remun = $resolved['remun'];
            $excelDetails = $resolved['excelDetails'];
            $akunPegawai = $pegawai->akun;

            $password = (string) ($request->query('password')
                ?: ($pegawai->nik ?: ($akunPegawai?->nik ?: 'SIREMUN2026')));

            $pdf = Pdf::loadView('pdf.slip_gaji', [
                'pegawai' => $pegawai,
                'remun' => $remun,
                'excelDetails' => $excelDetails,
                'namaPeriode' => $remun->periode->nama_periode ?? ('Periode #' . $remun->id_periode),
                'tanggalCetak' => now()->format('d-m-Y H:i'),
            ])->setPaper('a4', 'portrait');

            if ($password !== '') {
                $pdf->setEncryption($password, $password, ['print', 'copy']);
            }

            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $pegawai->nama_pegawai ?? $pegawai->id_pegawai);
            $filename = 'Slip_Gaji_' . $safeName . '_Periode_' . $remun->id_periode . '.pdf';

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'X-PDF-Password' => $password,
                'Access-Control-Expose-Headers' => 'Content-Disposition, X-PDF-Password',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal generate PDF Slip Gaji: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengunduh Slip Gaji PDF: ' . $e->getMessage(),
            ], 500);
        }
    }
}
