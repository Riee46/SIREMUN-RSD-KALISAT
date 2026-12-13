<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LaporanController extends Controller
{
    private const BULAN_INDO = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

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
        $idPeriode = $request->query('id_periode') ?? $request->input('id_periode');
        $tahun = $request->query('tahun') ?? $request->input('tahun');
        $bulan = $request->query('bulan') ?? $request->input('bulan');
        $rentang = $request->query('rentang') ?? $request->input('rentang');
        $tanggalMulai = $request->query('tanggal_mulai') ?? $request->query('start_date');
        $tanggalSelesai = $request->query('tanggal_selesai') ?? $request->query('end_date');
        $profesi = $request->query('profesi') ?? $request->input('profesi');
        $search = $request->query('search') ?? $request->input('search');

        $query = PerhitunganRemunerasi::with(['pegawai', 'periode'])
            ->whereIn('status_perhitungan', ['terverifikasi', 'final']);

        if (!empty($idPeriode) && !in_array(strtolower((string) $idPeriode), ['semua', 'all'], true)) {
            $query->where('id_periode', $idPeriode);
        }

        if (!empty($tahun) && !in_array(strtolower((string) $tahun), ['semua', 'all'], true)) {
            $query->whereHas('periode', function ($q) use ($tahun) {
                $q->where(function ($sub) use ($tahun) {
                    $sub->whereYear('tanggal_mulai', $tahun)
                        ->orWhere('nama_periode', 'like', "%{$tahun}%");
                });
            });
        }

        if (!empty($bulan) && !in_array(strtolower((string) $bulan), ['semua', 'all'], true)) {
            $bulanInt = $this->parseBulan($bulan);
            if ($bulanInt !== null) {
                $namaBulanIndo = self::BULAN_INDO[$bulanInt] ?? null;
                $query->whereHas('periode', function ($q) use ($bulanInt, $namaBulanIndo) {
                    $q->where(function ($sub) use ($bulanInt, $namaBulanIndo) {
                        $sub->whereMonth('tanggal_mulai', $bulanInt);
                        if ($namaBulanIndo) {
                            $sub->orWhere('nama_periode', 'like', "%{$namaBulanIndo}%");
                        }
                    });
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
            } elseif (
                preg_match('/^([a-z0-9]+)\s*(?:-|s\/d|sd|to|,)\s*([a-z0-9]+)$/i', $rentangNorm, $rangeParts)
                && $this->parseBulan($rangeParts[1]) !== null
                && $this->parseBulan($rangeParts[2]) !== null
            ) {
                // Format rentang bulan dari Frontend CardPeriode / Laporan.tsx: contoh "01-06" atau "Juli-September"
                $m1 = (int) $this->parseBulan($rangeParts[1]);
                $m2 = (int) $this->parseBulan($rangeParts[2]);
                $mStart = min($m1, $m2);
                $mEnd = max($m1, $m2);
                $monthsInRange = range($mStart, $mEnd);

                $query->whereHas('periode', function ($q) use ($monthsInRange) {
                    $q->where(function ($sub) use ($monthsInRange) {
                        foreach ($monthsInRange as $idx => $mInt) {
                            $namaBulan = self::BULAN_INDO[$mInt] ?? null;
                            if ($idx === 0) {
                                $sub->whereMonth('tanggal_mulai', $mInt);
                            } else {
                                $sub->orWhereMonth('tanggal_mulai', $mInt);
                            }
                            if ($namaBulan) {
                                $sub->orWhere('nama_periode', 'like', "%{$namaBulan}%");
                            }
                        }
                    });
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
     * Format satu baris perhitungan menjadi struktur rincian lengkap yang selaras dengan CardDetailLaporan.tsx & PDF Landscape
     */
    private function formatRincianItem(PerhitunganRemunerasi $item, Collection $excelGroup): array
    {
        $potonganPengganti = (float) ($item->potongan_pengganti ?? 0);
        $totalBruto = (float) ($item->total_bruto ?? 0);
        $totalPajak = (float) ($item->total_pajak ?? 0);
        $totalDiterima = (float) ($item->total_diterima ?? 0);

        $jasaPelayanan = $totalBruto + $potonganPengganti;
        $totalPotongan = $totalPajak + $potonganPengganti;

        $hasExcel = $excelGroup->isNotEmpty();
        $rjBpjs = (float) $excelGroup->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $riBpjs = (float) $excelGroup->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $raber = (float) $excelGroup->whereIn('kategori', ['raber', 'raber_icu'])->sum('nominal_jasa');
        $rjUmumExcel = (float) $excelGroup->where('kategori', 'rj_umum')->sum('nominal_jasa');
        $riUmumExcel = (float) $excelGroup->where('kategori', 'ri_umum')->sum('nominal_jasa');
        $okExcel = (float) $excelGroup->where('kategori', 'ok')->sum('nominal_jasa');

        $totalJasaRajalDb = (float) ($item->jasa_rajal ?? 0);
        $totalJasaRanapDb = (float) ($item->jasa_ranap ?? 0);
        $totalJasaOperasiDb = (float) ($item->jasa_operasi ?? 0);
        $jasaOpMata = (float) ($item->jasa_operasi_mata ?? 0);

        // CardDetailLaporan.tsx membaca:
        // - dokter.jasa_rajal untuk kolom "RJ Umum"
        // - dokter.jasa_ranap untuk kolom "RI Umum"
        // - dokter.jasa_operasi untuk kolom "Operasi" (terpisah dari dokter.jasa_operasi_mata)
        $rjUmum = $hasExcel ? $rjUmumExcel : max(0.0, $totalJasaRajalDb - $rjBpjs);
        $riUmum = $hasExcel ? $riUmumExcel : max(0.0, $totalJasaRanapDb - $riBpjs - $raber);
        $operasiOk = ($hasExcel && $okExcel > 0)
            ? $okExcel
            : max(0.0, $totalJasaOperasiDb - $jasaOpMata);

        $jasaIgd = (float) ($item->jasa_igd ?? $item->jasa_jaga_visite ?? 0);
        $jasaAnestesi = (float) ($item->jasa_anestesi ?? 0);
        $insentifEracs = (float) ($item->insentif_eracs ?? 0);
        $jasaXray = (float) ($item->jasa_radiologi_xray ?? 0);
        $jasaUsg = (float) ($item->jasa_radiologi_usg ?? 0);
        $jasaPatologi = (float) ($item->jasa_patologi_klinik ?? 0);
        $jasaEko = (float) ($item->jasa_ekokardiografi ?? 0);
        $jasaPenunjangDb = (float) ($item->jasa_penunjang ?? 0);
        $jasaKepantasan = (float) ($item->penyesuaian_kepantasan ?? 0);

        if ($jasaPenunjangDb > 0 && ($jasaXray + $jasaUsg + $jasaPatologi + $jasaEko) <= 0) {
            $jasaPatologi = $jasaPenunjangDb;
        }

        // Fallback konsisten untuk data lama/seeder (semua kolom komponen 0 tetapi total_bruto > 0)
        $sumKomp = $rjUmum + $riUmum + $riBpjs + $rjBpjs + $raber + $operasiOk + $jasaOpMata
            + $jasaIgd + $jasaAnestesi + $insentifEracs + $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko + $jasaKepantasan;
        $effectiveBrutoFallback = $totalBruto > 0 ? $totalBruto : ($totalDiterima + $totalPajak);
        $isLegacySeederFallback = false;
        if ($sumKomp <= 0 && $effectiveBrutoFallback > 0) {
            $rjUmum = $effectiveBrutoFallback;
            $isLegacySeederFallback = true;
        }

        // 7 Kolom Informasional Jumlah Pasien/Tindakan + jumlah tindakan komponen manual (murni informasional, tidak mengubah rumus nominal)
        $jmlPasienRjBpjs = ((int) ($item->jumlah_pasien_rj_bpjs ?? 0)) > 0
            ? (int) $item->jumlah_pasien_rj_bpjs
            : (int) $excelGroup->where('kategori', 'rj_bpjs')->sum('jumlah_pasien');
        $jmlPasienRjUmum = ((int) ($item->jumlah_pasien_rj_umum ?? 0)) > 0
            ? (int) $item->jumlah_pasien_rj_umum
            : (((int) $excelGroup->where('kategori', 'rj_umum')->sum('jumlah_pasien'))
                ?: ($isLegacySeederFallback ? max(1, (int) ($item->total_pelayanan ?: $item->total_pasien ?: 1)) : 0));
        $jmlPasienRiBpjs = ((int) ($item->jumlah_pasien_ri_bpjs ?? 0)) > 0
            ? (int) $item->jumlah_pasien_ri_bpjs
            : (int) $excelGroup->where('kategori', 'ri_bpjs')->sum('jumlah_pasien');
        $jmlPasienRiUmum = ((int) ($item->jumlah_pasien_ri_umum ?? 0)) > 0
            ? (int) $item->jumlah_pasien_ri_umum
            : (int) $excelGroup->where('kategori', 'ri_umum')->sum('jumlah_pasien');
        $jmlPasienRaber = ((int) ($item->jumlah_pasien_raber ?? 0)) > 0
            ? (int) $item->jumlah_pasien_raber
            : (int) $excelGroup->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien');
        $jmlPasienOperasi = ((int) ($item->jumlah_pasien_operasi ?? 0)) > 0
            ? (int) $item->jumlah_pasien_operasi
            : (((int) $excelGroup->where('kategori', 'ok')->sum('jumlah_pasien'))
                ?: ($operasiOk > 0 ? max(1, (int) round($operasiOk / 1500000)) : 0));
        $jmlPasienAnestesi = ((int) ($item->jumlah_pasien_anestesi ?? 0)) > 0
            ? (int) $item->jumlah_pasien_anestesi
            : ($jasaAnestesi > 0 ? max(1, (int) round($jasaAnestesi / 300000)) : 0);

        $jmlShiftIgd = $jasaIgd > 0 ? max(1, (int) round($jasaIgd / 350000)) : 0;
        $jmlEracs = $insentifEracs > 0 ? max(1, (int) round($insentifEracs / 100000)) : 0;
        $jmlXray = $jasaXray > 0 ? max(1, (int) round($jasaXray / 8000)) : 0;
        $jmlUsg = $jasaUsg > 0 ? max(1, (int) round($jasaUsg / 50000)) : 0;
        $jmlPatologi = $jasaPatologi > 0 ? max(1, (int) round($jasaPatologi / 2000)) : 0;
        $jmlEko = $jasaEko > 0 ? max(1, (int) round($jasaEko / 75000)) : 0;
        $jmlOpMata = $jasaOpMata > 0 ? max(1, (int) round($jasaOpMata / 260000)) : 0;

        return [
            'id_perhitungan' => $item->id_perhitungan,
            'id_periode' => $item->id_periode,
            'nama_periode' => $item->periode->nama_periode ?? ('Periode #' . $item->id_periode),
            'id_pegawai' => $item->id_pegawai,
            'nama_pegawai' => $item->pegawai->nama_pegawai ?? '-',
            'nama_dokter' => $item->pegawai->nama_pegawai ?? '-',
            'nama_tenaga_medis' => $item->pegawai->nama_pegawai ?? '-',
            'nip' => $item->pegawai->nip ?? '-',
            'nik' => $item->pegawai->nik ?? '-',
            'profesi' => $item->pegawai->profesi ?? '-',
            'unit_kerja' => $item->pegawai->unit_kerja ?? '-',
            // 7 Field Informasional Jumlah Pasien/Tindakan + alias persis CardDetailLaporan.tsx
            'jumlah_pasien_rj_bpjs' => $jmlPasienRjBpjs,
            'jumlah_pasien_rj_umum' => $jmlPasienRjUmum,
            'jumlah_pasien_ri_bpjs' => $jmlPasienRiBpjs,
            'jumlah_pasien_ri_umum' => $jmlPasienRiUmum,
            'jumlah_pasien_raber' => $jmlPasienRaber,
            'jumlah_pasien_operasi' => $jmlPasienOperasi,
            'jumlah_pasien_anestesi' => $jmlPasienAnestesi,
            'jumlah_rj_bpjs' => $jmlPasienRjBpjs,
            'jumlah_rj_umum' => $jmlPasienRjUmum,
            'jumlah_ri_bpjs' => $jmlPasienRiBpjs,
            'jumlah_ri_umum' => $jmlPasienRiUmum,
            'jumlah_raber' => $jmlPasienRaber,
            'jumlah_operasi' => $jmlPasienOperasi,
            'jumlah_anestesi' => $jmlPasienAnestesi,
            'jumlah_shift_igd' => $jmlShiftIgd,
            'jumlah_eracs' => $jmlEracs,
            'jumlah_pasien_xray' => $jmlXray,
            'jumlah_pasien_usg' => $jmlUsg,
            'jumlah_tindakan_patologi' => $jmlPatologi,
            'jumlah_pasien_ekokardiografi' => $jmlEko,
            'jumlah_operasi_mata' => $jmlOpMata,
            'jumlah_pasien_kategori' => [
                'rj_bpjs' => $jmlPasienRjBpjs,
                'rj_umum' => $jmlPasienRjUmum,
                'ri_bpjs' => $jmlPasienRiBpjs,
                'ri_umum' => $jmlPasienRiUmum,
                'raber' => $jmlPasienRaber,
                'operasi' => $jmlPasienOperasi,
                'anestesi' => $jmlPasienAnestesi,
            ],
            // Data Excel (5 kolom sesuai CardDetailLaporan.tsx & PDF)
            'rj_umum' => $rjUmum,
            'ri_umum' => $riUmum,
            'ri_bpjs' => $riBpjs,
            'rj_bpjs' => $rjBpjs,
            'raber' => $raber,
            'subtotal_rj_umum' => $rjUmum,
            'subtotal_ri_umum' => $riUmum,
            'subtotal_ri_bpjs' => $riBpjs,
            'subtotal_rj_bpjs' => $rjBpjs,
            'subtotal_raber' => $raber,
            'jasa_rajal' => $rjUmum,
            'jasa_ranap' => $riUmum,
            'total_jasa_rajal' => $totalJasaRajalDb,
            'total_jasa_ranap' => $totalJasaRanapDb,
            // Tambahan Manual & Pengurangan (10 kolom sesuai CardDetailLaporan.tsx & PDF)
            'jasa_igd' => $jasaIgd,
            'jasa_anestesi' => $jasaAnestesi,
            'insentif_eracs' => $insentifEracs,
            'jasa_radiologi_xray' => $jasaXray,
            'jasa_radiologi_usg' => $jasaUsg,
            'jasa_patologi_klinik' => $jasaPatologi,
            'jasa_ekokardiografi' => $jasaEko,
            'jasa_operasi_mata' => $jasaOpMata,
            'jasa_operasi' => $operasiOk,
            'operasi_ok' => $operasiOk,
            'total_jasa_operasi' => $totalJasaOperasiDb,
            'jasa_penunjang' => $jasaPenunjangDb,
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
            'penyesuaian_kepantasan' => $jasaKepantasan,
            // Ringkasan & Hasil Akhir
            'jasa_pelayanan' => $jasaPelayanan,
            'jasa_pelayanan_format' => 'Rp ' . number_format($jasaPelayanan, 0, ',', '.'),
            'potongan' => $totalPotongan,
            'potongan_format' => 'Rp ' . number_format($totalPotongan, 0, ',', '.'),
            'remunerasi' => $totalDiterima,
            'remunerasi_format' => 'Rp ' . number_format($totalDiterima, 0, ',', '.'),
            'total_bruto' => $totalBruto,
            'total_bruto_format' => 'Rp ' . number_format($totalBruto, 0, ',', '.'),
            'total_pajak' => $totalPajak,
            'total_pajak_format' => 'Rp ' . number_format($totalPajak, 0, ',', '.'),
            'total_diterima' => $totalDiterima,
            'total_diterima_format' => 'Rp ' . number_format($totalDiterima, 0, ',', '.'),
            'status_perhitungan' => $item->status_perhitungan,
            'tanggal_perhitungan' => $item->tanggal_perhitungan,
        ];
    }

    /**
     * Format tanggal ke Bahasa Indonesia (contoh: 09 Desember 2026)
     */
    private function formatTanggalIndonesia($date = null): string
    {
        $timestamp = $date ? strtotime((string) $date) : time();
        $hari = date('d', $timestamp);
        $bulan = self::BULAN_INDO[(int) date('n', $timestamp)] ?? date('F', $timestamp);
        $tahun = date('Y', $timestamp);

        return "{$hari} {$bulan} {$tahun}";
    }

    /**
     * Ambil logo RSD Kalisat dalam bentuk Base64 Data URI agar selalu tampil tajam di DomPDF
     */
    private function getLogoBase64(): ?string
    {
        $candidates = [
            public_path('images/logorsdkalisat.png'),
            base_path('../Frontend-Siremun/src/assets/logorsdkalisat.png'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                $mime = 'image/png';
                $data = @file_get_contents($path);
                if ($data !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($data);
                }
            }
        }

        return null;
    }

    /**
     * Susun daftar opsi filter (profesi, periode dengan prioritas periode terverifikasi di atas, tahun)
     */
    private function buildFilterOptions(): array
    {
        $profesiOptions = Pegawai::whereNotNull('profesi')
            ->where('profesi', '!=', '')
            ->distinct()
            ->orderBy('profesi', 'asc')
            ->pluck('profesi')
            ->values();

        $verifiedPeriodeIds = PerhitunganRemunerasi::whereIn('status_perhitungan', ['terverifikasi', 'final'])
            ->distinct()
            ->pluck('id_periode')
            ->map(fn($id) => (int) $id)
            ->all();

        $allPeriode = PeriodeRemunerasi::orderBy('tanggal_mulai', 'desc')
            ->orderBy('id_periode', 'desc')
            ->get(['id_periode', 'nama_periode', 'tanggal_mulai', 'tanggal_selesai']);

        // Prioritaskan periode yang sudah memiliki data terverifikasi agar fallback periode[0] di DetailLaporan.tsx tidak kosong
        $periodeOptions = $allPeriode
            ->sortByDesc(function ($p) use ($verifiedPeriodeIds) {
                $hasVerified = in_array((int) $p->id_periode, $verifiedPeriodeIds, true) ? 1 : 0;
                $ts = !empty($p->tanggal_mulai) ? strtotime((string) $p->tanggal_mulai) : 0;
                return sprintf('%d_%012d_%08d', $hasVerified, max(0, $ts), (int) $p->id_periode);
            })
            ->values()
            ->map(function ($p) use ($verifiedPeriodeIds) {
                return [
                    'id_periode' => $p->id_periode,
                    'nama_periode' => $p->nama_periode,
                    'tanggal_mulai' => $p->tanggal_mulai,
                    'tanggal_selesai' => $p->tanggal_selesai,
                    'has_verified' => in_array((int) $p->id_periode, $verifiedPeriodeIds, true),
                ];
            });

        $tahunOptions = $allPeriode
            ->map(function ($p) {
                if (!empty($p->tanggal_mulai)) {
                    return (string) date('Y', strtotime((string) $p->tanggal_mulai));
                }
                if (!empty($p->nama_periode) && preg_match('/(20\d{2})/', (string) $p->nama_periode, $m)) {
                    return $m[1];
                }
                return null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return [
            'profesi' => $profesiOptions,
            'periode' => $periodeOptions,
            'tahun' => $tahunOptions,
        ];
    }

    /**
     * Pipeline tunggal query & mapping data laporan yang digunakan bersama oleh `index` (Web JSON) dan `exportPdf` (Blade PDF)
     * agar seluruh baris dokter, nominal subtotal, jumlah pasien/tindakan, dan grand total 100% identik.
     */
    private function buildLaporanDataset(Request $request, bool $defaultToLatestVerifiedPeriode = false): array
    {
        if (
            $defaultToLatestVerifiedPeriode
            && !$request->filled('id_periode')
            && !$request->filled('tahun')
            && !$request->filled('bulan')
            && !$request->filled('rentang')
            && !$request->filled('tanggal_mulai')
            && !$request->filled('tanggal_selesai')
        ) {
            $latestVerifiedPeriodeId = PerhitunganRemunerasi::whereIn('status_perhitungan', ['terverifikasi', 'final'])
                ->orderBy('id_periode', 'desc')
                ->value('id_periode');
            if ($latestVerifiedPeriodeId) {
                $request->merge(['id_periode' => $latestVerifiedPeriodeId]);
            }
        }

        $records = $this->buildLaporanQuery($request)
            ->orderBy('id_periode', 'desc')
            ->orderBy('id_perhitungan', 'asc')
            ->get();

        $idPeriodeReq = $request->query('id_periode') ?? $request->input('id_periode');
        $namaPeriode = null;
        if (!empty($idPeriodeReq) && !in_array(strtolower((string) $idPeriodeReq), ['semua', 'all'], true)) {
            $namaPeriode = PeriodeRemunerasi::where('id_periode', $idPeriodeReq)->value('nama_periode');
        }

        $periodeIds = $records->pluck('id_periode')->unique()->values()->all();
        $excelAll = !empty($periodeIds)
            ? DB::table('import_remunerasi_details')
                ->whereIn('id_periode', $periodeIds)
                ->get()
                ->groupBy(fn($row) => $row->id_periode . '_' . $row->id_pegawai)
            : collect();

        $daftarRincian = $records->map(function ($item) use ($excelAll) {
            $excelGroup = $excelAll->get($item->id_periode . '_' . $item->id_pegawai, collect());
            return $this->formatRincianItem($item, $excelGroup);
        })->values();

        if (!$namaPeriode && $records->pluck('id_periode')->unique()->count() === 1 && $daftarRincian->isNotEmpty()) {
            $namaPeriode = $daftarRincian->first()['nama_periode'] ?? null;
        } elseif (!$namaPeriode && $request->filled('rentang') && !in_array(strtolower((string) $request->query('rentang')), ['semua', 'all'], true)) {
            $namaPeriode = 'Rentang ' . $request->query('rentang') . ($request->filled('tahun') ? ' (' . $request->query('tahun') . ')' : '');
        } elseif (!$namaPeriode && ($request->filled('bulan') || $request->filled('tahun'))) {
            $bInt = $this->parseBulan($request->query('bulan'));
            $bLabel = $bInt ? (self::BULAN_INDO[$bInt] ?? $request->query('bulan')) : $request->query('bulan');
            $namaPeriode = trim(($bLabel ? $bLabel . ' ' : '') . ($request->query('tahun') ?? '')) ?: null;
        }

        $totalBruto = (float) $daftarRincian->sum('total_bruto');
        $totalPajak = (float) $daftarRincian->sum('total_pajak');
        $totalDiterima = (float) $daftarRincian->sum('total_diterima');
        $grandTotalJasa = (float) $daftarRincian->sum('jasa_pelayanan');
        $grandTotalPotongan = (float) $daftarRincian->sum('potongan');
        $jumlahTenagaMedis = $daftarRincian->pluck('id_pegawai')->unique()->count();

        $grandTotals = [
            'rj_umum' => (float) $daftarRincian->sum('subtotal_rj_umum'),
            'ri_umum' => (float) $daftarRincian->sum('subtotal_ri_umum'),
            'ri_bpjs' => (float) $daftarRincian->sum('subtotal_ri_bpjs'),
            'rj_bpjs' => (float) $daftarRincian->sum('subtotal_rj_bpjs'),
            'raber' => (float) $daftarRincian->sum('subtotal_raber'),
            'jasa_igd' => (float) $daftarRincian->sum('jasa_igd'),
            'jasa_anestesi' => (float) $daftarRincian->sum('jasa_anestesi'),
            'insentif_eracs' => (float) $daftarRincian->sum('insentif_eracs'),
            'jasa_radiologi_xray' => (float) $daftarRincian->sum('jasa_radiologi_xray'),
            'jasa_radiologi_usg' => (float) $daftarRincian->sum('jasa_radiologi_usg'),
            'jasa_patologi_klinik' => (float) $daftarRincian->sum('jasa_patologi_klinik'),
            'jasa_ekokardiografi' => (float) $daftarRincian->sum('jasa_ekokardiografi'),
            'jasa_operasi_mata' => (float) $daftarRincian->sum('jasa_operasi_mata'),
            'jasa_operasi' => (float) $daftarRincian->sum('jasa_operasi'),
            'pengurangan_jasa_pelayanan' => (float) $daftarRincian->sum('pengurangan_jasa_pelayanan'),
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
        ];

        $grandTotalsPasien = [
            'rj_umum' => (int) $daftarRincian->sum('jumlah_pasien_rj_umum'),
            'ri_umum' => (int) $daftarRincian->sum('jumlah_pasien_ri_umum'),
            'ri_bpjs' => (int) $daftarRincian->sum('jumlah_pasien_ri_bpjs'),
            'rj_bpjs' => (int) $daftarRincian->sum('jumlah_pasien_rj_bpjs'),
            'raber' => (int) $daftarRincian->sum('jumlah_pasien_raber'),
            'igd' => (int) $daftarRincian->sum('jumlah_shift_igd'),
            'anestesi' => (int) $daftarRincian->sum('jumlah_pasien_anestesi'),
            'eracs' => (int) $daftarRincian->sum('jumlah_eracs'),
            'xray' => (int) $daftarRincian->sum('jumlah_pasien_xray'),
            'usg' => (int) $daftarRincian->sum('jumlah_pasien_usg'),
            'patologi' => (int) $daftarRincian->sum('jumlah_tindakan_patologi'),
            'eko' => (int) $daftarRincian->sum('jumlah_pasien_ekokardiografi'),
            'operasi_mata' => (int) $daftarRincian->sum('jumlah_operasi_mata'),
            'operasi' => (int) $daftarRincian->sum('jumlah_pasien_operasi'),
        ];

        return [
            'records' => $records,
            'rincian' => $daftarRincian,
            'nama_periode' => $namaPeriode,
            'jumlah_tenaga_medis' => $jumlahTenagaMedis,
            'total_data' => $daftarRincian->count(),
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
            'grand_total_jasa' => $grandTotalJasa,
            'grand_total_potongan' => $grandTotalPotongan,
            'grand_totals' => $grandTotals,
            'grand_totals_pasien' => $grandTotalsPasien,
        ];
    }

    /**
     * Endpoint 1: GET /api/laporan/remunerasi
     * Menampilkan ringkasan & rincian laporan remunerasi terverifikasi (Super Admin & Ketua Remunerasi)
     */
    public function index(Request $request)
    {
        $dataset = $this->buildLaporanDataset($request, false);
        $filters = $this->buildFilterOptions();
        $profesiOptions = $filters['profesi'];

        if ($dataset['rincian']->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'is_empty' => true,
                'message' => 'Data Remunerasi Tidak Ditemukan!',
                'data' => [
                    'ringkasan' => [
                        'nama_periode' => $dataset['nama_periode'],
                        'jumlah_tenaga_medis' => 0,
                        'total_data' => 0,
                        'total_jasa_pelayanan' => 0,
                        'total_jasa_pelayanan_format' => 'Rp 0',
                        'total_potongan' => 0,
                        'total_potongan_format' => 'Rp 0',
                        'total_bruto' => 0,
                        'total_bruto_format' => 'Rp 0',
                        'total_pajak' => 0,
                        'total_pajak_format' => 'Rp 0',
                        'total_diterima' => 0,
                        'total_diterima_format' => 'Rp 0',
                    ],
                    'grand_totals' => $dataset['grand_totals'],
                    'grand_totals_pasien' => $dataset['grand_totals_pasien'],
                    'filter_options' => $filters,
                    'list_profesi' => $profesiOptions,
                    'rincian' => [],
                ],
            ], 200);
        }

        return response()->json([
            'status' => 'success',
            'is_empty' => false,
            'message' => 'Laporan remunerasi terverifikasi berhasil dimuat.',
            'data' => [
                'ringkasan' => [
                    'nama_periode' => $dataset['nama_periode'],
                    'jumlah_tenaga_medis' => $dataset['jumlah_tenaga_medis'],
                    'total_data' => $dataset['total_data'],
                    'total_jasa_pelayanan' => $dataset['grand_total_jasa'],
                    'total_jasa_pelayanan_format' => 'Rp ' . number_format($dataset['grand_total_jasa'], 0, ',', '.'),
                    'total_potongan' => $dataset['grand_total_potongan'],
                    'total_potongan_format' => 'Rp ' . number_format($dataset['grand_total_potongan'], 0, ',', '.'),
                    'total_bruto' => $dataset['total_bruto'],
                    'total_bruto_format' => 'Rp ' . number_format($dataset['total_bruto'], 0, ',', '.'),
                    'total_pajak' => $dataset['total_pajak'],
                    'total_pajak_format' => 'Rp ' . number_format($dataset['total_pajak'], 0, ',', '.'),
                    'total_diterima' => $dataset['total_diterima'],
                    'total_diterima_format' => 'Rp ' . number_format($dataset['total_diterima'], 0, ',', '.'),
                ],
                'grand_totals' => $dataset['grand_totals'],
                'grand_totals_pasien' => $dataset['grand_totals_pasien'],
                'filter_options' => $filters,
                'list_profesi' => $profesiOptions,
                'rincian' => $dataset['rincian'],
            ],
        ], 200);
    }

    /**
     * Endpoint 2: GET /api/laporan/remunerasi/export-pdf
     * Mengunduh laporan resmi RSD Kalisat dalam format PDF A4 Landscape menggunakan dataset yang 100% identik dengan `index()`
     */
    public function exportPdf(Request $request)
    {
        try {
            $this->ensureDompdfDirectories();

            $dataset = $this->buildLaporanDataset($request, true);
            $password = $request->query('password');
            $namaPeriode = $dataset['nama_periode'] ?: 'Semua Periode';

            // Tentukan label filter profesi
            $rawProfesi = trim((string) ($request->query('profesi') ?? ''));
            $isSemuaProfesi = ($rawProfesi === '' || in_array(strtolower($rawProfesi), ['semua', 'all', 'semua profesi'], true));
            $filterProfesi = $isSemuaProfesi ? 'Semua Profesi' : $rawProfesi;

            $pegawaiList = $dataset['rincian'];

            $pdf = Pdf::loadView('pdf.laporan_remunerasi', [
                'periode' => $namaPeriode,
                'jumlah_tenaga_medis' => $dataset['jumlah_tenaga_medis'],
                'filter_profesi' => $filterProfesi,
                'grand_total_jasa' => $dataset['grand_total_jasa'],
                'grand_total_potongan' => $dataset['grand_total_potongan'],
                'grand_total_bruto' => $dataset['total_bruto'],
                'grand_total_pajak' => $dataset['total_pajak'],
                'grand_total_remunerasi' => $dataset['total_diterima'],
                'grand_totals' => $dataset['grand_totals'],
                'grand_totals_pasien' => $dataset['grand_totals_pasien'],
                'pegawai' => $pegawaiList->toArray(),
                'tanggal_cetak' => $this->formatTanggalIndonesia(now()),
                'ketua_remunerasi' => 'dr. Koeshar Yudaryarto',
                'logo_base64' => $this->getLogoBase64(),
            ])->setPaper('A4', 'landscape');

            $headers = [
                'Content-Type' => 'application/pdf',
                'Access-Control-Expose-Headers' => 'Content-Disposition, X-PDF-Password',
            ];

            if ($password !== null && $password !== '') {
                $pwdStr = (string) $password;
                $pdf->setEncryption($pwdStr, $pwdStr, ['print', 'copy']);
                $headers['X-PDF-Password'] = $pwdStr;
            }

            $periodeSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $namaPeriode), '_');
            if ($periodeSlug === '') {
                $periodeSlug = now()->format('Ymd');
            }

            if (!$isSemuaProfesi) {
                $profesiSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $filterProfesi), '_');
                $filename = "Laporan_Remunerasi_{$periodeSlug}_{$profesiSlug}.pdf";
            } else {
                $filename = "Laporan_Remunerasi_{$periodeSlug}.pdf";
            }

            $headers['Content-Disposition'] = 'attachment; filename="' . $filename . '"';

            return response($pdf->output(), 200, $headers);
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
                $byPerhitungan = PerhitunganRemunerasi::where('id_perhitungan', $id_periode)->first();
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
            ->whereIn('status_perhitungan', ['terverifikasi', 'final'])
            ->first();

        if (!$remun) {
            $remun = PerhitunganRemunerasi::with('periode')
                ->where('id_pegawai', $pegawai->id_pegawai)
                ->where('id_perhitungan', $id_periode)
                ->whereIn('status_perhitungan', ['terverifikasi', 'final'])
                ->first();
        }

        // Fallback ke perhitungan periode berjalan jika sudah tercatat di database
        if (!$remun) {
            $remun = PerhitunganRemunerasi::with('periode')
                ->where('id_pegawai', $pegawai->id_pegawai)
                ->where(function ($q) use ($id_periode) {
                    $q->where('id_periode', $id_periode)
                      ->orWhere('id_perhitungan', $id_periode);
                })
                ->first();
        }

        if (!$remun) {
            return [
                'error' => response()->json([
                    'status' => 'error',
                    'message' => 'Slip gaji tidak ditemukan untuk periode ini.'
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
        $rincianFormatted = $this->formatRincianItem($remun, $excelDetails);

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
                'jumlah_pasien_rj_bpjs' => $rincianFormatted['jumlah_pasien_rj_bpjs'],
                'jumlah_pasien_rj_umum' => $rincianFormatted['jumlah_pasien_rj_umum'],
                'jumlah_pasien_ri_bpjs' => $rincianFormatted['jumlah_pasien_ri_bpjs'],
                'jumlah_pasien_ri_umum' => $rincianFormatted['jumlah_pasien_ri_umum'],
                'jumlah_pasien_raber' => $rincianFormatted['jumlah_pasien_raber'],
                'jumlah_pasien_operasi' => $rincianFormatted['jumlah_pasien_operasi'],
                'jumlah_pasien_anestesi' => $rincianFormatted['jumlah_pasien_anestesi'],
                'jumlah_pasien_kategori' => $rincianFormatted['jumlah_pasien_kategori'],
                'data_excel' => [
                    'rj_umum' => $rincianFormatted['rj_umum'],
                    'ri_umum' => $rincianFormatted['ri_umum'],
                    'ri_bpjs' => $rincianFormatted['ri_bpjs'],
                    'rj_bpjs' => $rincianFormatted['rj_bpjs'],
                    'raber_icu' => (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa'),
                    'raber' => $rincianFormatted['raber'],
                    'operasi_ok' => $rincianFormatted['operasi_ok'],
                    'pasien' => [
                        'rj_umum' => $rincianFormatted['jumlah_pasien_rj_umum'],
                        'ri_umum' => $rincianFormatted['jumlah_pasien_ri_umum'],
                        'ri_bpjs' => $rincianFormatted['jumlah_pasien_ri_bpjs'],
                        'rj_bpjs' => $rincianFormatted['jumlah_pasien_rj_bpjs'],
                        'raber' => $rincianFormatted['jumlah_pasien_raber'],
                        'operasi' => $rincianFormatted['jumlah_pasien_operasi'],
                        'anestesi' => $rincianFormatted['jumlah_pasien_anestesi'],
                    ],
                ],
                'tambahan_manual' => [
                    'igd' => $rincianFormatted['jasa_igd'],
                    'anestesi' => $rincianFormatted['jasa_anestesi'],
                    'eracs' => $rincianFormatted['insentif_eracs'],
                    'radiologi_xray' => $rincianFormatted['jasa_radiologi_xray'],
                    'radiologi_usg' => $rincianFormatted['jasa_radiologi_usg'],
                    'patologi_klinik' => $rincianFormatted['jasa_patologi_klinik'],
                    'ekokardiografi' => $rincianFormatted['jasa_ekokardiografi'],
                    'operasi_mata' => $rincianFormatted['jasa_operasi_mata'],
                    'operasi' => $rincianFormatted['jasa_operasi'],
                    'pengurangan_jasa_pelayanan' => $rincianFormatted['pengurangan_jasa_pelayanan'],
                    'jasa_kepantasan' => $rincianFormatted['penyesuaian_kepantasan'],
                ],
                'komponen_pendapatan' => [
                    'rj_umum' => $rincianFormatted['rj_umum'],
                    'ri_umum' => $rincianFormatted['ri_umum'],
                    'ri_bpjs' => $rincianFormatted['ri_bpjs'],
                    'rj_bpjs' => $rincianFormatted['rj_bpjs'],
                    'raber' => $rincianFormatted['raber'],
                    'jasa_rajal' => $rincianFormatted['rj_umum'],
                    'jasa_ranap' => $rincianFormatted['ri_umum'],
                    'jasa_operasi' => $rincianFormatted['jasa_operasi'],
                    'jasa_anestesi' => $rincianFormatted['jasa_anestesi'],
                    'insentif_eracs' => $rincianFormatted['insentif_eracs'],
                    'jasa_igd' => $rincianFormatted['jasa_igd'],
                    'jasa_radiologi_xray' => $rincianFormatted['jasa_radiologi_xray'],
                    'jasa_radiologi_usg' => $rincianFormatted['jasa_radiologi_usg'],
                    'jasa_patologi_klinik' => $rincianFormatted['jasa_patologi_klinik'],
                    'jasa_ekokardiografi' => $rincianFormatted['jasa_ekokardiografi'],
                    'jasa_operasi_mata' => $rincianFormatted['jasa_operasi_mata'],
                    'jasa_penunjang' => (float) ($remun->jasa_penunjang ?? 0),
                    'potongan_pengganti' => $rincianFormatted['pengurangan_jasa_pelayanan'],
                    'pengurangan_jasa_pelayanan' => $rincianFormatted['pengurangan_jasa_pelayanan'],
                    'penyesuaian_kepantasan' => $rincianFormatted['penyesuaian_kepantasan'],
                ],
                'ringkasan' => [
                    'total_pelayanan' => (int) ($remun->total_pelayanan ?? 0),
                    'total_pasien' => (int) ($remun->total_pasien ?? 0),
                    'total_diterima' => (float) $remun->total_diterima,
                    'total_diterima_format' => 'Rp ' . number_format((float) $remun->total_diterima, 0, ',', '.'),
                    'status_perhitungan' => in_array($remun->status_perhitungan, ['terverifikasi', 'final'], true) ? 'terverifikasi' : $remun->status_perhitungan,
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

            $rincianFormatted = $this->formatRincianItem($remun, $excelDetails);

            $pdf = Pdf::loadView('pdf.slip_gaji', [
                'pegawai' => $pegawai,
                'remun' => $remun,
                'rincian' => $rincianFormatted,
                'excelDetails' => $excelDetails,
                'namaPeriode' => $remun->periode->nama_periode ?? ('Periode #' . $remun->id_periode),
                'tanggalCetak' => $this->formatTanggalIndonesia(now()),
                'logo_base64' => $this->getLogoBase64(),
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
