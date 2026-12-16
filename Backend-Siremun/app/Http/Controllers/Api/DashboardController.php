<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\Pelayanan;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Definisi urutan kategori tindakan standar Tenaga Medis beserta pemetaan ke 5 grup layanan utama:
     * 1. Rawat Jalan (RJ Umum + RJ BPJS)
     * 2. Rawat Inap (RI Umum + RI BPJS)
     * 3. Operasi (Operasi OK + Operasi Mata)
     * 4. Anestesi (Anestesi + ERACS)
     * 5. Pelayanan Khusus (Raber + Lab/Patologi Klinik + Radiologi X-Ray & USG + Echo/Ekokardiografi)
     */
    private const KATEGORI_TINDAKAN_MAP = [
        'RJ Umum' => 'Rawat Jalan',
        'RJ BPJS' => 'Rawat Jalan',
        'RI Umum' => 'Rawat Inap',
        'RI BPJS' => 'Rawat Inap',
        'Raber' => 'Pelayanan Khusus',
        'IGD' => 'Pelayanan Khusus',
        'Anestesi' => 'Anestesi',
        'ERACS' => 'Anestesi',
        'Radiologi X-Ray' => 'Pelayanan Khusus',
        'Radiologi USG' => 'Pelayanan Khusus',
        'Patologi Klinik' => 'Pelayanan Khusus',
        'Ekokardiografi' => 'Pelayanan Khusus',
        'Operasi Mata' => 'Operasi',
        'Operasi' => 'Operasi',
    ];

    /**
     * Ambil Daftar Seluruh Periode (Untuk Selector / Navigasi Bulan di Frontend)
     */
    public function listPeriode()
    {
        // Pastikan periode bulan & tahun berjalan (Asia/Jakarta) otomatis tersedia dan aktif
        PeriodeRemunerasi::getOrCreateCurrentPeriode();

        $columns = ['id_periode', 'nama_periode', 'tanggal_mulai', 'tanggal_selesai'];
        if (Schema::hasColumn('periode_remunerasi', 'status')) {
            $columns[] = 'status';
        }

        $periode = PeriodeRemunerasi::orderBy('tanggal_mulai', 'asc')
            ->orderBy('id_periode', 'asc')
            ->get($columns);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar periode berhasil dimuat',
            'data' => $periode
        ], 200);
    }

    /**
     * Tentukan periode target secara identik untuk seluruh endpoint:
     * - Gunakan id_periode dari request jika dikirim.
     * - Gunakan firstOrCreate periode bulan & tahun berjalan (Asia/Jakarta) sebagai default aktif.
     * - Jika $idPegawai disertakan (Tenaga Medis), utamakan periode aktif/terbaru yang sudah memiliki baris di `perhitungan_remunerasi`
     *   agar Dashboard, Rincian Remunerasi, dan Detail Tindakan selalu membaca periode & status yang 100% sama.
     */
    private function resolveTargetPeriode(Request $request, ?string $idPegawai = null): ?PeriodeRemunerasi
    {
        $idPeriode = $request->query('id_periode') ?? $request->input('id_periode');
        if (!empty($idPeriode) && (string) $idPeriode !== '0') {
            return PeriodeRemunerasi::find($idPeriode);
        }

        $defaultPeriode = PeriodeRemunerasi::getOrCreateCurrentPeriode();

        if ($idPegawai && $defaultPeriode) {
            $hasRemunOnDefault = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
                ->where('id_periode', $defaultPeriode->id_periode)
                ->exists();

            if (!$hasRemunOnDefault) {
                // Utamakan periode terbaru yang memiliki data di perhitungan_remunerasi
                $latestPegawaiRemun = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
                    ->orderBy('id_periode', 'desc')
                    ->first();
                if ($latestPegawaiRemun) {
                    $fallbackPeriode = PeriodeRemunerasi::find($latestPegawaiRemun->id_periode);
                    if ($fallbackPeriode) {
                        return $fallbackPeriode;
                    }
                }

                // Jika belum ada di perhitungan_remunerasi sama sekali, cek import_remunerasi_details
                $hasExcelOnDefault = DB::table('import_remunerasi_details')
                    ->where('id_pegawai', $idPegawai)
                    ->where('id_periode', $defaultPeriode->id_periode)
                    ->exists();
                if (!$hasExcelOnDefault) {
                    $latestExcelPeriodeId = DB::table('import_remunerasi_details')
                        ->where('id_pegawai', $idPegawai)
                        ->orderBy('id_periode', 'desc')
                        ->value('id_periode');
                    if ($latestExcelPeriodeId) {
                        $fallbackExcelPeriode = PeriodeRemunerasi::find($latestExcelPeriodeId);
                        if ($fallbackExcelPeriode) {
                            return $fallbackExcelPeriode;
                        }
                    }
                }
            }
        }

        return $defaultPeriode;
    }

    /**
     * Helper deteksi profil Pegawai dari akun yang sedang login (beserta fallback NIK, NIP, dan Nama)
     */
    private function resolvePegawaiFromRequest(Request $request): ?Pegawai
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        if (($user->role ?? 'user') !== 'user' && $request->filled('id_pegawai')) {
            return Pegawai::where('id_pegawai', $request->query('id_pegawai'))
                ->orWhere('nik', $request->query('id_pegawai'))
                ->orWhere('nip', $request->query('id_pegawai'))
                ->first();
        }

        $user->load('pegawai');
        $pegawai = $user->pegawai;

        if (!$pegawai && !empty($user->id_pegawai)) {
            $pegawai = Pegawai::find(trim((string) $user->id_pegawai));
        }

        if (!$pegawai && !empty($user->nik)) {
            $pegawai = Pegawai::where('nik', trim((string) $user->nik))->first();
            if ($pegawai) {
                $user->id_pegawai = $pegawai->id_pegawai;
                $user->save();
            }
        }

        if (!$pegawai && !empty($user->nip)) {
            $pegawai = Pegawai::where('nip', trim((string) $user->nip))->first();
            if ($pegawai) {
                $user->id_pegawai = $pegawai->id_pegawai;
                $user->save();
            }
        }

        if (!$pegawai && !empty($user->nama)) {
            $pegawai = Pegawai::where('nama_pegawai', trim((string) $user->nama))->first();
            if ($pegawai) {
                $user->id_pegawai = $pegawai->id_pegawai;
                $user->save();
            }
        }

        return $pegawai;
    }

    /**
     * Susun blok identitas pegawai yang tidak pernah kosong ('-') selama akun atau pegawai tersedia
     */
    private function buildIdentitasPegawai(?Pegawai $pegawai, $user): array
    {
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai ?? '-';
        $nama = $pegawai?->nama_pegawai ?? $user?->nama ?? 'Tenaga Medis';
        $nik = $pegawai?->nik ?? $user?->nik ?? '-';
        $nip = $pegawai?->nip ?? $user?->nip ?? '-';
        $profesi = $pegawai?->profesi ?? $user?->profesi ?? 'Tenaga Medis';
        $jabatan = $pegawai?->jabatan ?? 'Tenaga Medis';
        $unitKerja = $pegawai?->unit_kerja ?? 'RSD Kalisat';

        return [
            'id_pegawai' => $idPegawai,
            'nama' => $nama,
            'nama_dokter' => $nama,
            'nama_pegawai' => $nama,
            'nik' => $nik,
            'nip' => $nip,
            'profesi' => $profesi,
            'jabatan' => $jabatan,
            'unit_kerja' => $unitKerja,
            'email' => $user?->email,
            'no_hp' => $user?->nomor_whatsapp,
        ];
    }

    /**
     * Konversi nilai rupiah komponen manual menjadi jumlah tindakan riil sesuai rumus tarif tetap SIREMUN
     */
    private function hitungJumlahDariTarif(float $nominal, float $tarifSatuan): int
    {
        if ($nominal <= 0 || $tarifSatuan <= 0) {
            return 0;
        }

        return max(1, (int) round($nominal / $tarifSatuan));
    }

    /**
     * Klasifikasikan baris tabel legacy `pelayanan` ke dalam salah satu kategori standar Tenaga Medis
     */
    private function mapLegacyPelayananKategori(string $jenisTindakan, string $sumberData): string
    {
        $teks = strtolower(trim($jenisTindakan . ' ' . $sumberData));

        if (str_contains($teks, 'eracs')) {
            return 'ERACS';
        }
        if (str_contains($teks, 'anestesi')) {
            return 'Anestesi';
        }
        if (str_contains($teks, 'mata')) {
            return 'Operasi Mata';
        }
        if (str_contains($teks, 'operasi') || str_contains($teks, 'bedah') || str_contains($teks, 'ok')) {
            return 'Operasi';
        }
        if (str_contains($teks, 'igd') || str_contains($teks, 'gawat darurat') || str_contains($teks, 'jaga')) {
            return 'IGD';
        }
        if (str_contains($teks, 'x-ray') || str_contains($teks, 'xray') || str_contains($teks, 'rontgen')) {
            return 'Radiologi X-Ray';
        }
        if (str_contains($teks, 'usg')) {
            return 'Radiologi USG';
        }
        if (str_contains($teks, 'radiologi')) {
            return 'Radiologi X-Ray';
        }
        if (str_contains($teks, 'patologi') || str_contains($teks, 'lab')) {
            return 'Patologi Klinik';
        }
        if (str_contains($teks, 'eko') || str_contains($teks, 'echo')) {
            return 'Ekokardiografi';
        }
        if (str_contains($teks, 'raber')) {
            return 'Raber';
        }
        if (str_contains($teks, 'inap') || str_contains($teks, 'ranap') || str_contains($teks, 'visite')) {
            return str_contains($teks, 'bpjs') ? 'RI BPJS' : 'RI Umum';
        }
        if (str_contains($teks, 'bpjs')) {
            return 'RJ BPJS';
        }

        return 'RJ Umum';
    }

    /**
     * Engine Tunggal Evaluasi Data Tenaga Medis (`userDashboard`, `rincianRemunerasiUser`, `detailTindakanUser`)
     * Menjamin sumber data, filter periode/status, fallback data lama/seeder (total_bruto > 0 namun komponen 0),
     * total tindakan, dan total remunerasi 100% konsisten di ketiga halaman Tenaga Medis.
     */
    private function evaluateTenagaMedisPeriode(?Pegawai $pegawai, $user, ?PeriodeRemunerasi $periode): array
    {
        $identitas = $this->buildIdentitasPegawai($pegawai, $user);

        $emptyItems = collect(array_keys(self::KATEGORI_TINDAKAN_MAP))
            ->map(fn($kat) => [
                'kategori' => $kat,
                'jumlah' => 0,
                'total_tarif' => 0,
                'nominal_jasa' => 0,
                'nominal_jasa_format' => 'Rp 0',
            ])
            ->values()
            ->all();

        if (!$periode) {
            return [
                'sudah_terverifikasi' => false,
                'status_perhitungan' => 'belum_ada',
                'pesan_status' => 'Data periode remunerasi belum tersedia.',
                'penyesuaian_kepantasan' => 0,
                'catatan_penyesuaian' => null,
                'potongan_pengganti' => 0,
                'total_bruto' => 0,
                'total_pajak' => 0,
                'total_diterima' => 0,
                'identitas_dokter' => $identitas,
                'header' => [
                    'id_periode' => 0,
                    'id_perhitungan' => 0,
                    'periode' => '-',
                    'tenaga_medis' => $identitas['nama_dokter'],
                    'profesi' => $identitas['profesi'],
                    'total_diterima' => 0,
                    'total_diterima_format' => 'Rp 0',
                ],
                'kategori' => [],
                'komponen' => [],
                'jumlah_pasien_kategori' => [],
                'jumlah_tindakan' => [],
                'data_excel' => [
                    'rj_umum' => 0, 'ri_umum' => 0, 'ri_bpjs' => 0, 'rj_bpjs' => 0, 'raber_icu' => 0, 'raber' => 0, 'operasi_ok' => 0,
                ],
                'tambahan_manual' => [
                    'igd' => 0, 'anestesi' => 0, 'eracs' => 0, 'radiologi_xray' => 0, 'radiologi_usg' => 0,
                    'patologi_klinik' => 0, 'ekokardiografi' => 0, 'operasi_mata' => 0, 'operasi' => 0,
                    'pengurangan_jasa_pelayanan' => 0, 'jasa_kepantasan' => 0,
                ],
                'input_manual' => [],
                'pengurangan' => ['pengurangan_jasa_pelayanan' => 0, 'pajak_pph21' => 0],
                'hasil_akhir' => ['total_bruto' => 0, 'total_pajak' => 0, 'total_diterima' => 0, 'total_diterima_format' => 'Rp 0'],
                'daftar_tindakan' => [],
                'tindakan_items' => $emptyItems,
                'total_tindakan' => 0,
                'total_pasien' => 0,
                'rincian_remunerasi' => null,
            ];
        }

        $idPeriode = (int) $periode->id_periode;
        $namaPeriode = $periode->nama_periode ?? ('Periode #' . $idPeriode);
        $tanggalDefault = $periode->tanggal_selesai ?? now()->toDateString();
        $idPegawai = $pegawai?->id_pegawai ?? ($user?->id_pegawai ?: null);

        // Sumber utama tunggal: perhitungan_remunerasi pada periode target
        $remun = $idPegawai
            ? PerhitunganRemunerasi::with('periode')
                ->where('id_pegawai', $idPegawai)
                ->where('id_periode', $idPeriode)
                ->orderByDesc('id_perhitungan')
                ->first()
            : null;

        $excelDetails = $idPegawai
            ? DB::table('import_remunerasi_details')
                ->where('id_periode', $idPeriode)
                ->where('id_pegawai', $idPegawai)
                ->get()
            : collect();

        $pelayananRows = $idPegawai
            ? Pelayanan::where('id_periode', $idPeriode)
                ->where('id_pegawai', $idPegawai)
                ->get()
            : collect();

        $hasExcel = $excelDetails->isNotEmpty();
        $mergedBase = PerhitunganRemunerasi::resolveMergedDetail($remun, $excelDetails);

        $rjBpjs = $mergedBase['rj_bpjs'];
        $riBpjs = $mergedBase['ri_bpjs'];
        $raberIcu = $mergedBase['raber_icu'];
        $raberTotal = $mergedBase['raber'];
        $rjUmum = $mergedBase['is_legacy_fallback'] ? 0.0 : $mergedBase['rj_umum'];
        $riUmum = $mergedBase['ri_umum'];
        $okExcelJasa = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');
        $okExcelTarif = $mergedBase['tarif_ok'];
        $jasaOpMata = $mergedBase['jasa_operasi_mata'];
        $operasiOk = $mergedBase['operasi_ok'];

        $jasaIgd = $mergedBase['jasa_igd'];
        $jasaAnestesi = $mergedBase['jasa_anestesi'];
        $insentifEracs = $mergedBase['insentif_eracs'];
        $jasaXray = $mergedBase['jasa_radiologi_xray'];
        $jasaUsg = $mergedBase['jasa_radiologi_usg'];
        $jasaPatologi = $mergedBase['jasa_patologi_klinik'];
        $jasaEko = $mergedBase['jasa_ekokardiografi'];
        $jasaPenunjangDb = $mergedBase['jasa_penunjang'];
        $jasaKepantasan = $mergedBase['penyesuaian_kepantasan'];
        $potonganPengganti = $mergedBase['potongan_pengganti'];

        $totalBrutoDb = (float) ($remun->total_bruto ?? 0);
        $totalPajakDb = (float) ($remun->total_pajak ?? 0);
        $totalDiterimaDb = (float) ($remun->total_diterima ?? 0);

        $sumKomponen = $rjUmum + $riUmum + $riBpjs + $rjBpjs + $raberTotal
            + $operasiOk + $jasaOpMata + $jasaIgd + $jasaAnestesi + $insentifEracs
            + $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko + $jasaKepantasan;

        // FALLBACK KONSISTEN DATA LAMA / SEEDER:
        // Jika seluruh kolom komponen jasa bernilai 0 namun total_bruto > 0 (atau total_diterima > 0),
        // distribusikan ke komponen yang sesuai agar total di Dashboard, Rincian, dan Detail Tindakan 100% sama.
        $isLegacySeederFallback = false;
        $effectiveBrutoFallback = $totalBrutoDb > 0 ? $totalBrutoDb : ($totalDiterimaDb + $totalPajakDb);

        if ($remun && $sumKomponen <= 0 && $effectiveBrutoFallback > 0) {
            $isLegacySeederFallback = true;

            // Cek tabel legacy detail_remunerasi terlebih dahulu jika ada
            $legacyDetails = Schema::hasTable('detail_remunerasi')
                ? DB::table('detail_remunerasi')->where('id_perhitungan', $remun->id_perhitungan)->get()
                : collect();

            if ($legacyDetails->isNotEmpty() && (float) $legacyDetails->sum('nilai') > 0) {
                foreach ($legacyDetails as $ld) {
                    $katLd = $this->mapLegacyPelayananKategori((string) ($ld->nama_komponen ?? ''), (string) ($ld->kategori ?? ''));
                    $valLd = (float) ($ld->nilai ?? 0);
                    if ($katLd === 'RJ BPJS') $rjBpjs += $valLd;
                    elseif ($katLd === 'RI Umum') $riUmum += $valLd;
                    elseif ($katLd === 'RI BPJS') $riBpjs += $valLd;
                    elseif ($katLd === 'Raber') $raberTotal += $valLd;
                    elseif ($katLd === 'Operasi') $operasiOk += $valLd;
                    elseif ($katLd === 'Operasi Mata') $jasaOpMata += $valLd;
                    elseif ($katLd === 'Anestesi') $jasaAnestesi += $valLd;
                    elseif ($katLd === 'ERACS') $insentifEracs += $valLd;
                    elseif ($katLd === 'IGD') $jasaIgd += $valLd;
                    elseif ($katLd === 'Radiologi X-Ray') $jasaXray += $valLd;
                    elseif ($katLd === 'Radiologi USG') $jasaUsg += $valLd;
                    elseif ($katLd === 'Patologi Klinik') $jasaPatologi += $valLd;
                    elseif ($katLd === 'Ekokardiografi') $jasaEko += $valLd;
                    else $rjUmum += $valLd;
                }
            } elseif ($pelayananRows->isNotEmpty() && (int) $pelayananRows->sum('jumlah_tindakan') > 0) {
                $totalTindPel = (int) $pelayananRows->sum('jumlah_tindakan');
                $allocated = 0.0;
                $lastIdx = $pelayananRows->count() - 1;
                foreach ($pelayananRows->values() as $idx => $pRow) {
                    $katPel = $this->mapLegacyPelayananKategori((string) $pRow->jenis_tindakan, (string) $pRow->sumber_data);
                    $share = ($idx === $lastIdx)
                        ? max(0.0, $effectiveBrutoFallback - $allocated)
                        : round($effectiveBrutoFallback * (((int) $pRow->jumlah_tindakan) / $totalTindPel), 2);
                    $allocated += $share;

                    if ($katPel === 'RJ BPJS') $rjBpjs += $share;
                    elseif ($katPel === 'RI Umum') $riUmum += $share;
                    elseif ($katPel === 'RI BPJS') $riBpjs += $share;
                    elseif ($katPel === 'Raber') $raberTotal += $share;
                    elseif ($katPel === 'Operasi') $operasiOk += $share;
                    elseif ($katPel === 'Operasi Mata') $jasaOpMata += $share;
                    elseif ($katPel === 'Anestesi') $jasaAnestesi += $share;
                    elseif ($katPel === 'ERACS') $insentifEracs += $share;
                    elseif ($katPel === 'IGD') $jasaIgd += $share;
                    elseif ($katPel === 'Radiologi X-Ray') $jasaXray += $share;
                    elseif ($katPel === 'Radiologi USG') $jasaUsg += $share;
                    elseif ($katPel === 'Patologi Klinik') $jasaPatologi += $share;
                    elseif ($katPel === 'Ekokardiografi') $jasaEko += $share;
                    else $rjUmum += $share;
                }
            } else {
                // Pure seeder row: tempatkan pada RJ Umum secara konsisten agar Rincian & Detail Tindakan selaras
                $rjUmum = $effectiveBrutoFallback;
            }
        }

        $computedSumBruto = max(
            0.0,
            $rjUmum + $rjBpjs + $riUmum + $riBpjs + $raberTotal + $operasiOk + $jasaOpMata
            + $jasaIgd + $jasaAnestesi + $insentifEracs + $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko
            + $jasaKepantasan - $potonganPengganti
        );

        $totalBruto = $remun
            ? ($totalBrutoDb > 0 ? $totalBrutoDb : ($effectiveBrutoFallback > 0 ? $effectiveBrutoFallback : $computedSumBruto))
            : $computedSumBruto;
        $totalPajak = $remun ? $totalPajakDb : 0.0;
        $totalDiterima = $remun
            ? ($totalDiterimaDb > 0 || $totalBruto <= 0 ? $totalDiterimaDb : max(0.0, $totalBruto - $totalPajak))
            : max(0.0, $totalBruto - $totalPajak);
        $totalDiterimaFormat = 'Rp ' . number_format($totalDiterima, 0, ',', '.');

        // Resolusi 7 jumlah pasien/tindakan kategori (prioritas kolom perhitungan_remunerasi -> import_remunerasi_details -> pelayanan -> fallback)
        $pelayananCountByKat = [];
        foreach ($pelayananRows as $pRow) {
            $k = $this->mapLegacyPelayananKategori((string) $pRow->jenis_tindakan, (string) $pRow->sumber_data);
            $pelayananCountByKat[$k] = ($pelayananCountByKat[$k] ?? 0) + (int) ($pRow->jumlah_tindakan ?? 0);
        }

        $jmlRjUmum = ((int) ($remun->jumlah_pasien_rj_umum ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_rj_umum
            : (((int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien'))
                ?: ((int) ($pelayananCountByKat['RJ Umum'] ?? 0)));
        if ($jmlRjUmum === 0 && $rjUmum > 0) {
            $jmlRjUmum = $isLegacySeederFallback
                ? max(1, (int) ($remun->total_pelayanan ?: $remun->total_pasien ?: 1))
                : $this->hitungJumlahDariTarif($rjUmum, 170000);
        }

        $jmlRjBpjs = ((int) ($remun->jumlah_pasien_rj_bpjs ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_rj_bpjs
            : (((int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien'))
                ?: ((int) ($pelayananCountByKat['RJ BPJS'] ?? 0)));
        if ($jmlRjBpjs === 0 && $rjBpjs > 0) {
            $jmlRjBpjs = $this->hitungJumlahDariTarif($rjBpjs, 170000);
        }

        $jmlRiUmum = ((int) ($remun->jumlah_pasien_ri_umum ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_ri_umum
            : (((int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien'))
                ?: ((int) ($pelayananCountByKat['RI Umum'] ?? 0)));
        if ($jmlRiUmum === 0 && $riUmum > 0) {
            $jmlRiUmum = $this->hitungJumlahDariTarif($riUmum, 140000);
        }

        $jmlRiBpjs = ((int) ($remun->jumlah_pasien_ri_bpjs ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_ri_bpjs
            : (((int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien'))
                ?: ((int) ($pelayananCountByKat['RI BPJS'] ?? 0)));
        if ($jmlRiBpjs === 0 && $riBpjs > 0) {
            $jmlRiBpjs = $this->hitungJumlahDariTarif($riBpjs, 140000);
        }

        $jmlRaber = ((int) ($remun->jumlah_pasien_raber ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_raber
            : (((int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien'))
                ?: ((int) ($pelayananCountByKat['Raber'] ?? 0)));
        if ($jmlRaber === 0 && $raberTotal > 0) {
            $jmlRaber = 1;
        }

        $jmlOperasiOk = ((int) ($remun->jumlah_pasien_operasi ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_operasi
            : (((int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'))
                ?: ((int) ($pelayananCountByKat['Operasi'] ?? 0)));
        if ($jmlOperasiOk === 0 && $operasiOk > 0) {
            $jmlOperasiOk = $this->hitungJumlahDariTarif($operasiOk, 1500000);
        }

        $jmlAnestesi = ((int) ($remun->jumlah_pasien_anestesi ?? 0)) > 0
            ? (int) $remun->jumlah_pasien_anestesi
            : ((int) ($pelayananCountByKat['Anestesi'] ?? 0));
        if ($jmlAnestesi === 0 && $jasaAnestesi > 0) {
            $jmlAnestesi = $this->hitungJumlahDariTarif($jasaAnestesi, 300000);
        }

        $shiftIgd = $jasaIgd > 0 ? $this->hitungJumlahDariTarif($jasaIgd, 350000) : (int) ($pelayananCountByKat['IGD'] ?? 0);
        $jumlahEracs = $insentifEracs > 0 ? $this->hitungJumlahDariTarif($insentifEracs, 100000) : (int) ($pelayananCountByKat['ERACS'] ?? 0);
        $jumlahXray = $jasaXray > 0 ? $this->hitungJumlahDariTarif($jasaXray, 8000) : (int) ($pelayananCountByKat['Radiologi X-Ray'] ?? 0);
        $jumlahUsg = $jasaUsg > 0 ? $this->hitungJumlahDariTarif($jasaUsg, 50000) : (int) ($pelayananCountByKat['Radiologi USG'] ?? 0);
        $jumlahPatologi = $jasaPatologi > 0 ? $this->hitungJumlahDariTarif($jasaPatologi, 2000) : (int) ($pelayananCountByKat['Patologi Klinik'] ?? 0);
        $jumlahEko = $jasaEko > 0 ? $this->hitungJumlahDariTarif($jasaEko, 75000) : (int) ($pelayananCountByKat['Ekokardiografi'] ?? 0);
        $jumlahOpMata = $jasaOpMata > 0 ? $this->hitungJumlahDariTarif($jasaOpMata, 260000) : (int) ($pelayananCountByKat['Operasi Mata'] ?? 0);

        $inputAnestesi = $jasaAnestesi > 0 ? (float) round($jasaAnestesi / 0.06) : 0;
        $inputOperasiOk = $okExcelTarif > 0 ? $okExcelTarif : ($operasiOk > 0 ? (float) round($operasiOk / 0.15) : 0);

        $categoryMatrix = [
            'RJ Umum' => ['jumlah' => $jmlRjUmum, 'nominal' => $rjUmum, 'tarif' => (float) $excelDetails->where('kategori', 'rj_umum')->sum('total_tarif') ?: ($rjUmum > 0 ? round($rjUmum / 0.17) : 0), 'sumber' => $hasExcel ? 'Data Excel' : 'Perhitungan Remunerasi', 'satuan' => 'pasien', 'rumus' => '17% × Tarif Pelayanan'],
            'RJ BPJS' => ['jumlah' => $jmlRjBpjs, 'nominal' => $rjBpjs, 'tarif' => (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('total_tarif') ?: ($rjBpjs > 0 ? round($rjBpjs / 0.17) : 0), 'sumber' => 'Data Excel', 'satuan' => 'pasien', 'rumus' => '17% × Tarif Excel'],
            'RI Umum' => ['jumlah' => $jmlRiUmum, 'nominal' => $riUmum, 'tarif' => (float) $excelDetails->where('kategori', 'ri_umum')->sum('total_tarif') ?: ($riUmum > 0 ? round($riUmum / 0.07) : 0), 'sumber' => $hasExcel ? 'Data Excel' : 'Perhitungan Remunerasi', 'satuan' => 'pasien', 'rumus' => '7% × Tarif Pelayanan'],
            'RI BPJS' => ['jumlah' => $jmlRiBpjs, 'nominal' => $riBpjs, 'tarif' => (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('total_tarif') ?: ($riBpjs > 0 ? round($riBpjs / 0.07) : 0), 'sumber' => 'Data Excel', 'satuan' => 'pasien', 'rumus' => '7% × Tarif Excel'],
            'Raber' => ['jumlah' => $jmlRaber, 'nominal' => $raberTotal, 'tarif' => (float) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('total_tarif') ?: $raberTotal, 'sumber' => 'Data Excel', 'satuan' => 'pasien', 'rumus' => 'Nominal Akhir Excel'],
            'IGD' => ['jumlah' => $shiftIgd, 'nominal' => $jasaIgd, 'tarif' => 350000, 'sumber' => 'Tambahan Manual', 'satuan' => 'shift', 'rumus' => 'Jumlah shift × Rp 350.000'],
            'Anestesi' => ['jumlah' => $jmlAnestesi, 'nominal' => $jasaAnestesi, 'tarif' => $inputAnestesi, 'sumber' => 'Tambahan Manual', 'satuan' => 'tindakan', 'rumus' => '(15% × 40%) × Tarif Operasi'],
            'ERACS' => ['jumlah' => $jumlahEracs, 'nominal' => $insentifEracs, 'tarif' => 100000, 'sumber' => 'Tambahan Manual', 'satuan' => 'tindakan', 'rumus' => 'Jumlah tindakan × Rp 100.000'],
            'Radiologi X-Ray' => ['jumlah' => $jumlahXray, 'nominal' => $jasaXray, 'tarif' => 8000, 'sumber' => 'Tambahan Manual', 'satuan' => 'pasien', 'rumus' => 'Jumlah pasien × Rp 8.000'],
            'Radiologi USG' => ['jumlah' => $jumlahUsg, 'nominal' => $jasaUsg, 'tarif' => 50000, 'sumber' => 'Tambahan Manual', 'satuan' => 'pasien', 'rumus' => 'Jumlah pasien × Rp 50.000'],
            'Patologi Klinik' => ['jumlah' => $jumlahPatologi, 'nominal' => $jasaPatologi, 'tarif' => 2000, 'sumber' => 'Tambahan Manual', 'satuan' => 'tindakan', 'rumus' => 'Jumlah tindakan × Rp 2.000'],
            'Ekokardiografi' => ['jumlah' => $jumlahEko, 'nominal' => $jasaEko, 'tarif' => 75000, 'sumber' => 'Tambahan Manual', 'satuan' => 'pasien', 'rumus' => 'Jumlah pasien × Rp 75.000'],
            'Operasi Mata' => ['jumlah' => $jumlahOpMata, 'nominal' => $jasaOpMata, 'tarif' => 260000, 'sumber' => 'Tambahan Manual', 'satuan' => 'tindakan', 'rumus' => 'Jumlah tindakan × Rp 260.000'],
            'Operasi' => ['jumlah' => $jmlOperasiOk, 'nominal' => $operasiOk, 'tarif' => $inputOperasiOk, 'sumber' => $okExcelJasa > 0 ? 'Data Excel' : 'Tambahan Manual', 'satuan' => 'tindakan', 'rumus' => '15% × Tarif Operasi'],
        ];

        $tindakanItems = [];
        $daftarTindakan = [];
        $totalTindakan = 0;
        $tglTindakan = $remun?->tanggal_perhitungan ?: $tanggalDefault;

        foreach (array_keys(self::KATEGORI_TINDAKAN_MAP) as $katName) {
            $meta = $categoryMatrix[$katName];
            $jml = (int) $meta['jumlah'];
            $nom = (float) $meta['nominal'];
            $trf = (float) $meta['tarif'];

            $totalTindakan += $jml;

            $tindakanItems[] = [
                'kategori' => $katName,
                'jumlah' => $jml,
                'total_tarif' => $trf,
                'nominal_jasa' => $nom,
                'nominal_jasa_format' => 'Rp ' . number_format($nom, 0, ',', '.'),
            ];

            if ($jml > 0 || $nom > 0) {
                $daftarTindakan[] = [
                    'nama_tindakan' => $katName,
                    'sumber' => $meta['sumber'],
                    'tanggal' => $tglTindakan,
                    'jumlah_tindakan' => $jml,
                    'satuan' => $meta['satuan'],
                    'tarif_dasar' => $trf,
                    'rumus' => $meta['rumus'],
                    'jasa_pelayanan' => $nom,
                    'total' => $nom,
                    'total_format' => 'Rp ' . number_format($nom, 0, ',', '.'),
                ];
            }
        }

        // Jika total_tindakan masih 0 namun record perhitungan_remunerasi menyimpan total_pelayanan > 0, sinkronkan ke RJ Umum
        if ($totalTindakan === 0 && $remun && ((int) ($remun->total_pelayanan ?? 0) > 0 || (int) ($remun->total_pasien ?? 0) > 0)) {
            $fallbackCount = max(1, (int) ($remun->total_pelayanan ?: $remun->total_pasien));
            $totalTindakan = $fallbackCount;
            $jmlRjUmum = $fallbackCount;
            $tindakanItems[0]['jumlah'] = $fallbackCount;
            $daftarTindakan[] = [
                'nama_tindakan' => 'RJ Umum',
                'sumber' => 'Perhitungan Remunerasi',
                'tanggal' => $tglTindakan,
                'jumlah_tindakan' => $fallbackCount,
                'satuan' => 'pasien',
                'tarif_dasar' => $totalBruto,
                'rumus' => 'Rekap Perhitungan Remunerasi',
                'jasa_pelayanan' => $rjUmum,
                'total' => $rjUmum,
                'total_format' => 'Rp ' . number_format($rjUmum, 0, ',', '.'),
            ];
        }

        $totalPasien = max($totalTindakan, (int) ($remun->total_pasien ?? 0));

        $inputManual = [
            'shiftIgd' => $shiftIgd,
            'jumlah_shift_igd' => $shiftIgd,
            'anestesi' => $inputAnestesi,
            'jumlah_pasien_anestesi' => $jmlAnestesi,
            'eracs' => $jumlahEracs,
            'xray' => $jumlahXray,
            'jumlah_pasien_xray' => $jumlahXray,
            'usg' => $jumlahUsg,
            'jumlah_pasien_usg' => $jumlahUsg,
            'patologi' => $jumlahPatologi,
            'jumlah_tindakan_patologi' => $jumlahPatologi,
            'ekokardiografi' => $jumlahEko,
            'jumlah_pasien_ekokardiografi' => $jumlahEko,
            'operasiMata' => $jumlahOpMata,
            'jumlah_operasi_mata' => $jumlahOpMata,
            'operasi' => $inputOperasiOk,
            'jumlah_pasien_operasi' => $jmlOperasiOk,
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
        ];

        $dataExcelPasien = [
            'rj_umum' => $jmlRjUmum,
            'ri_umum' => $jmlRiUmum,
            'ri_bpjs' => $jmlRiBpjs,
            'rj_bpjs' => $jmlRjBpjs,
            'raber' => $jmlRaber,
            'operasi_ok' => $jmlOperasiOk,
            'operasi' => $jmlOperasiOk,
            'anestesi' => $jmlAnestesi,
            'igd' => $shiftIgd,
            'eracs' => $jumlahEracs,
            'radiologi_xray' => $jumlahXray,
            'radiologi_usg' => $jumlahUsg,
            'patologi_klinik' => $jumlahPatologi,
            'ekokardiografi' => $jumlahEko,
            'operasi_mata' => $jumlahOpMata,
        ];

        $kategoriMatrix = [
            'rj_umum' => ['pasien' => $jmlRjUmum, 'total_tarif' => (float) ($categoryMatrix['RJ Umum']['tarif'] ?? 0), 'nominal_jasa' => $rjUmum],
            'ri_umum' => ['pasien' => $jmlRiUmum, 'total_tarif' => (float) ($categoryMatrix['RI Umum']['tarif'] ?? 0), 'nominal_jasa' => $riUmum],
            'ri_bpjs' => ['pasien' => $jmlRiBpjs, 'total_tarif' => (float) ($categoryMatrix['RI BPJS']['tarif'] ?? 0), 'nominal_jasa' => $riBpjs],
            'rj_bpjs' => ['pasien' => $jmlRjBpjs, 'total_tarif' => (float) ($categoryMatrix['RJ BPJS']['tarif'] ?? 0), 'nominal_jasa' => $rjBpjs],
            'raber' => ['pasien' => $jmlRaber, 'total_tarif' => (float) ($categoryMatrix['Raber']['tarif'] ?? 0), 'nominal_jasa' => $raberTotal],
            'ok' => ['pasien' => $jmlOperasiOk, 'total_tarif' => (float) ($categoryMatrix['Operasi']['tarif'] ?? 0), 'nominal_jasa' => $operasiOk],
        ];

        $komponenLengkap = [
            'rj_umum' => $rjUmum,
            'rj_bpjs' => $rjBpjs,
            'ri_umum' => $riUmum,
            'ri_bpjs' => $riBpjs,
            'raber' => $raberTotal,
            'operasi_ok' => $operasiOk,
            'jasa_rajal' => $rjUmum + $rjBpjs,
            'jasa_ranap' => $riUmum + $riBpjs + $raberTotal,
            'jasa_operasi' => $operasiOk + $jasaOpMata,
            'jasa_anestesi' => $jasaAnestesi,
            'insentif_eracs' => $insentifEracs,
            'jasa_penunjang' => $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko,
            'jasa_jaga_visite' => $jasaIgd,
            'jasa_igd' => $jasaIgd,
            'jasa_radiologi_xray' => $jasaXray,
            'jasa_radiologi_usg' => $jasaUsg,
            'jasa_patologi_klinik' => $jasaPatologi,
            'jasa_ekokardiografi' => $jasaEko,
            'jasa_operasi_mata' => $jasaOpMata,
            'potongan_pengganti' => $potonganPengganti,
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
            'penyesuaian_kepantasan' => $jasaKepantasan,
        ];

        $rawStatus = $remun?->status_perhitungan ?? ($hasExcel ? 'draft' : 'belum_ada');
        $isVerified = in_array($rawStatus, ['terverifikasi', 'final'], true);
        $normalizedStatus = $isVerified ? 'terverifikasi' : (($rawStatus === 'perubahan_pengajuan') ? 'belum_diajukan' : $rawStatus);

        if ($isVerified) {
            $pesanStatus = "Data remunerasi periode {$namaPeriode} telah terverifikasi.";
        } elseif ($normalizedStatus === 'menunggu_verifikasi') {
            $pesanStatus = "Perhitungan remunerasi periode {$namaPeriode} sedang menunggu verifikasi Ketua Remunerasi.";
        } elseif (in_array($normalizedStatus, ['belum_diajukan', 'draft'], true)) {
            $pesanStatus = "Perhitungan remunerasi periode {$namaPeriode} telah tersimpan dan menunggu pengajuan verifikasi.";
        } else {
            $pesanStatus = "Data perhitungan remunerasi untuk periode {$namaPeriode} belum tersedia.";
        }

        $header = [
            'id_periode' => $idPeriode,
            'id_perhitungan' => (int) ($remun?->id_perhitungan ?? 0),
            'periode' => $namaPeriode,
            'tenaga_medis' => $identitas['nama_dokter'],
            'profesi' => $identitas['profesi'],
            'total_diterima' => $totalDiterima,
            'total_diterima_format' => $totalDiterimaFormat,
        ];

        $dataExcel = [
            'rj_umum' => $rjUmum,
            'ri_umum' => $riUmum,
            'ri_bpjs' => $riBpjs,
            'rj_bpjs' => $rjBpjs,
            'raber_icu' => $raberIcu,
            'raber' => $raberTotal,
            'operasi_ok' => $operasiOk,
            'pasien' => $dataExcelPasien,
        ];

        $catatanPenyesuaian = $remun?->catatan_penyesuaian;

        $tambahanManual = [
            'igd' => $jasaIgd,
            'anestesi' => $jasaAnestesi,
            'eracs' => $insentifEracs,
            'radiologi_xray' => $jasaXray,
            'radiologi_usg' => $jasaUsg,
            'patologi_klinik' => $jasaPatologi,
            'ekokardiografi' => $jasaEko,
            'operasi_mata' => $jasaOpMata,
            'operasi' => $operasiOk,
            'jumlah_shift_igd' => $shiftIgd,
            'jumlah_anestesi' => $jmlAnestesi,
            'jumlah_eracs' => $jumlahEracs,
            'jumlah_pasien_xray' => $jumlahXray,
            'jumlah_pasien_usg' => $jumlahUsg,
            'jumlah_tindakan_patologi' => $jumlahPatologi,
            'jumlah_pasien_ekokardiografi' => $jumlahEko,
            'jumlah_operasi_mata' => $jumlahOpMata,
            'jumlah_operasi' => $jmlOperasiOk,
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
            'jasa_kepantasan' => $jasaKepantasan,
            'penyesuaian_kepantasan' => $jasaKepantasan,
            'catatan_penyesuaian' => $catatanPenyesuaian,
            'input' => $inputManual,
            'penyesuaian_remunerasi' => [
                'nominal' => $jasaKepantasan,
                'alasan' => $catatanPenyesuaian,
            ],
        ];

        $pengurangan = [
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
            'potongan_pengganti' => $potonganPengganti,
            'pajak_pph21' => $totalPajak,
            'total_pajak' => $totalPajak,
        ];

        $hasilAkhir = [
            'penyesuaian_kepantasan' => $jasaKepantasan,
            'catatan_penyesuaian' => $catatanPenyesuaian,
            'potongan_pengganti' => $potonganPengganti,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
            'total_diterima_format' => $totalDiterimaFormat,
        ];

        $rincian = [
            'id_periode' => $idPeriode,
            'id_perhitungan' => (int) ($remun?->id_perhitungan ?? 0),
            'periode' => $namaPeriode,
            'penyesuaian_kepantasan' => $jasaKepantasan,
            'catatan_penyesuaian' => $catatanPenyesuaian,
            'potongan_pengganti' => $potonganPengganti,
            'total_remunerasi' => $totalDiterima,
            'total_remunerasi_format' => $totalDiterimaFormat,
            'total_diterima' => $totalDiterima,
            'total_diterima_format' => $totalDiterimaFormat,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_tindakan' => $totalTindakan,
            'total_pasien' => $totalPasien,
            'status_perhitungan' => $normalizedStatus,
            'header' => $header,
            'identitas_dokter' => $identitas,
            'kategori' => $kategoriMatrix,
            'komponen' => $komponenLengkap,
            'jumlah_pasien_kategori' => $dataExcelPasien,
            'jumlah_tindakan_kategori' => $dataExcelPasien,
            'data_excel' => $dataExcel,
            'tambahan_manual' => $tambahanManual,
            'input_manual' => $inputManual,
            'pengurangan' => $pengurangan,
            'hasil_akhir' => $hasilAkhir,
            'daftar_tindakan' => $daftarTindakan,
        ];

        return [
            'sudah_terverifikasi' => $isVerified,
            'status_perhitungan' => $normalizedStatus,
            'pesan_status' => $pesanStatus,
            'penyesuaian_kepantasan' => $jasaKepantasan,
            'catatan_penyesuaian' => $catatanPenyesuaian,
            'potongan_pengganti' => $potonganPengganti,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
            'identitas_dokter' => $identitas,
            'header' => $header,
            'kategori' => $kategoriMatrix,
            'komponen' => $komponenLengkap,
            'jumlah_pasien_kategori' => $dataExcelPasien,
            'jumlah_tindakan' => $dataExcelPasien,
            'data_excel' => $dataExcel,
            'tambahan_manual' => $tambahanManual,
            'input_manual' => $inputManual,
            'pengurangan' => $pengurangan,
            'hasil_akhir' => $hasilAkhir,
            'daftar_tindakan' => $daftarTindakan,
            'tindakan_items' => $tindakanItems,
            'total_tindakan' => $totalTindakan,
            'total_pasien' => $totalPasien,
            'rincian_remunerasi' => $rincian,
        ];
    }

    /**
     * Dashboard Pegawai / Tenaga Medis (Role: user)
     * GET /api/user/dashboard
     */
    public function userDashboard(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawaiFromRequest($request);
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai;
        $periode = $this->resolveTargetPeriode($request, $idPegawai ? (string) $idPegawai : null);

        $evaluated = $this->evaluateTenagaMedisPeriode($pegawai, $user, $periode);
        $isVerified = $evaluated['sudah_terverifikasi'];
        $totalTindakan = $evaluated['total_tindakan'];

        $detailTindakan = [
            'id_periode' => $periode?->id_periode,
            'periode' => $periode?->nama_periode ?? '-',
            'total_tindakan' => $totalTindakan,
            'totalTindakan' => $totalTindakan,
            'total_pasien' => $evaluated['total_pasien'],
            'is_contoh' => false,
            'isContoh' => false,
            'items' => $evaluated['tindakan_items'],
            'daftar_tindakan' => $evaluated['daftar_tindakan'],
            'status_tindakan' => [
                'tervalidasi' => $isVerified ? $totalTindakan : 0,
                'menunggu_validasi' => !$isVerified ? $totalTindakan : 0,
                'terverifikasi' => $isVerified ? $totalTindakan : 0,
                'menunggu_verifikasi' => !$isVerified ? $totalTindakan : 0,
            ],
            'rincian_tindakan' => $evaluated['daftar_tindakan'],
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Tenaga Medis berhasil dimuat',
            'data' => [
                'pegawai' => $evaluated['identitas_dokter'],
                'periode_terpilih' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                    'tanggal_mulai' => $periode->tanggal_mulai,
                    'tanggal_selesai' => $periode->tanggal_selesai,
                ] : null,
                'detail_tindakan' => $detailTindakan,
                'sudah_terverifikasi' => $isVerified,
                'status_perhitungan' => $evaluated['status_perhitungan'],
                'pesan_status' => $evaluated['pesan_status'],
                'rincian_remunerasi' => $evaluated['rincian_remunerasi'],
            ]
        ], 200);
    }

    /**
     * Endpoint Khusus: Detail Tindakan Tenaga Medis (Sumber & Filter Identik dengan Dashboard & Rincian)
     * GET /api/user/dashboard/detail-tindakan
     */
    public function detailTindakanUser(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawaiFromRequest($request);
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai;
        $periode = $this->resolveTargetPeriode($request, $idPegawai ? (string) $idPegawai : null);

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia.',
            ], 404);
        }

        $evaluated = $this->evaluateTenagaMedisPeriode($pegawai, $user, $periode);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail tindakan tenaga medis berhasil dimuat.',
            'data' => [
                'pegawai' => $evaluated['identitas_dokter'],
                'identitas_dokter' => $evaluated['identitas_dokter'],
                'periode' => [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                    'tanggal_mulai' => $periode->tanggal_mulai,
                    'tanggal_selesai' => $periode->tanggal_selesai,
                ],
                'nama_periode' => $periode->nama_periode,
                'status_perhitungan' => $evaluated['status_perhitungan'],
                'sudah_terverifikasi' => $evaluated['sudah_terverifikasi'],
                'total_tindakan' => $evaluated['total_tindakan'],
                'totalTindakan' => $evaluated['total_tindakan'],
                'total_pasien' => $evaluated['total_pasien'],
                'jumlah_kategori' => count($evaluated['tindakan_items']),
                'is_contoh' => false,
                'isContoh' => false,
                'items' => $evaluated['tindakan_items'],
                'rincian_kategori' => $evaluated['tindakan_items'],
                'daftar_tindakan' => $evaluated['daftar_tindakan'],
                'data_excel' => $evaluated['data_excel'],
                'tambahan_manual' => $evaluated['tambahan_manual'],
                'input_manual' => $evaluated['input_manual'],
                'hasil_akhir' => $evaluated['hasil_akhir'],
                'total_diterima' => $evaluated['hasil_akhir']['total_diterima'],
                'total_diterima_format' => $evaluated['hasil_akhir']['total_diterima_format'],
            ],
        ], 200);
    }

    /**
     * Endpoint Khusus: Rincian Remunerasi Tenaga Medis (Sumber & Filter Identik dengan Dashboard & Detail Tindakan)
     * GET /api/user/dashboard/rincian-remunerasi
     */
    public function rincianRemunerasiUser(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawaiFromRequest($request);
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai;
        $periode = $this->resolveTargetPeriode($request, $idPegawai ? (string) $idPegawai : null);

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'sudah_terverifikasi' => false,
                'message' => 'Data periode remunerasi tidak ditemukan.',
                'data' => $this->evaluateTenagaMedisPeriode($pegawai, $user, null),
            ], 404);
        }

        $evaluated = $this->evaluateTenagaMedisPeriode($pegawai, $user, $periode);

        $payloadData = [
            'sudah_terverifikasi' => $evaluated['sudah_terverifikasi'],
            'status_perhitungan' => $evaluated['status_perhitungan'],
            'pesan_status' => $evaluated['pesan_status'],
            'penyesuaian_kepantasan' => $evaluated['penyesuaian_kepantasan'],
            'catatan_penyesuaian' => $evaluated['catatan_penyesuaian'],
            'potongan_pengganti' => $evaluated['potongan_pengganti'],
            'total_bruto' => $evaluated['total_bruto'],
            'total_pajak' => $evaluated['total_pajak'],
            'total_diterima' => $evaluated['total_diterima'],
            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'tanggal_mulai' => $periode->tanggal_mulai,
                'tanggal_selesai' => $periode->tanggal_selesai,
            ],
            'pegawai' => $evaluated['identitas_dokter'],
            'header' => $evaluated['header'],
            'identitas_dokter' => $evaluated['identitas_dokter'],
            'kategori' => $evaluated['kategori'],
            'komponen' => $evaluated['komponen'],
            'jumlah_pasien_kategori' => $evaluated['jumlah_pasien_kategori'],
            'jumlah_tindakan' => $evaluated['jumlah_tindakan'],
            'data_excel' => $evaluated['data_excel'],
            'tambahan_manual' => $evaluated['tambahan_manual'],
            'input_manual' => $evaluated['input_manual'],
            'pengurangan' => $evaluated['pengurangan'],
            'hasil_akhir' => $evaluated['hasil_akhir'],
            'total_tindakan' => $evaluated['total_tindakan'],
            'total_pasien' => $evaluated['total_pasien'],
            'daftar_tindakan' => $evaluated['daftar_tindakan'],
            'rincian_remunerasi' => $evaluated['rincian_remunerasi'],
        ];

        return response()->json([
            'status' => 'success',
            'sudah_terverifikasi' => $evaluated['sudah_terverifikasi'],
            'message' => $evaluated['pesan_status'],
            'data' => $payloadData,
        ], 200);
    }

    /**
     * Dashboard Ketua Remunerasi (Role: ketua_remunerasi)
     * Menggunakan 1 helper bersama agar 100% identik dengan Superadmin.
     */
    public function ketuaDashboard(Request $request)
    {
        return $this->getStatistikPelayananDashboard($request);
    }

    /**
     * Dashboard Super Admin (Role: super_admin)
     * Menggunakan 1 helper bersama agar 100% identik dengan Ketua Remunerasi.
     */
    public function superAdminDashboard(Request $request)
    {
        return $this->getStatistikPelayananDashboard($request);
    }

    /**
     * Engine Agregasi Tepat 5 Kategori Pelayanan Rumah Sakit (Super Admin & Ketua Remunerasi):
     * 1. Rawat Jalan (Rawat Jalan Umum + Rawat Jalan BPJS)
     * 2. Rawat Inap (Rawat Inap Umum + Rawat Inap BPJS)
     * 3. Operasi
     * 4. Anestesi
     * 5. Pelayanan Khusus (Raber + Lab + Rad [X-Ray + USG] + Echo)
     * Dilengkapi fallback otomatis dari import_remunerasi_details dan tabel pelayanan untuk data periode lama.
     */
    private function aggregateStatistikPelayanan5Kategori(int $idPeriode): array
    {
        $subCounts = [
            'rj_bpjs' => 0,
            'rj_umum' => 0,
            'ri_bpjs' => 0,
            'ri_umum' => 0,
            'operasi' => 0,
            'anestesi' => 0,
            'raber' => 0,
            'lab' => 0,
            'radiologi' => 0,
            'echo' => 0,
        ];

        $perPegawaiCounts = [];
        $handledDoctors = [];

        $remunRows = PerhitunganRemunerasi::where('id_periode', $idPeriode)->get();
        $excelRows = DB::table('import_remunerasi_details')
            ->where('id_periode', $idPeriode)
            ->select(
                'id_pegawai',
                'kategori',
                DB::raw('SUM(jumlah_pasien) as total_pasien'),
                DB::raw('SUM(nominal_jasa) as total_jasa')
            )
            ->groupBy('id_pegawai', 'kategori')
            ->get()
            ->groupBy('id_pegawai');

        $pelayananRows = Pelayanan::where('id_periode', $idPeriode)->get();
        $pelayananByDoctor = $pelayananRows->groupBy('id_pegawai');

        // 1. Proses seluruh dokter yang memiliki baris perhitungan_remunerasi
        foreach ($remunRows as $remun) {
            $docId = (string) $remun->id_pegawai;
            $docExcel = $excelRows->get($docId, collect())->keyBy('kategori');
            $docPelayanan = $pelayananByDoctor->get($docId, collect());

            $rjBpjs = (int) ($remun->jumlah_pasien_rj_bpjs ?? 0);
            if ($rjBpjs <= 0 && $docExcel->has('rj_bpjs')) {
                $rjBpjs = (int) ($docExcel->get('rj_bpjs')->total_pasien ?? 0);
            }

            $rjUmum = (int) ($remun->jumlah_pasien_rj_umum ?? 0);
            if ($rjUmum <= 0 && $docExcel->has('rj_umum')) {
                $rjUmum = (int) ($docExcel->get('rj_umum')->total_pasien ?? 0);
            }
            if ($rjUmum <= 0 && $rjBpjs <= 0 && (float) ($remun->jasa_rajal ?? 0) > 0 && $docPelayanan->isEmpty()) {
                $rjUmum = $this->hitungJumlahDariTarif((float) $remun->jasa_rajal, 170000);
            }

            $riBpjs = (int) ($remun->jumlah_pasien_ri_bpjs ?? 0);
            if ($riBpjs <= 0 && $docExcel->has('ri_bpjs')) {
                $riBpjs = (int) ($docExcel->get('ri_bpjs')->total_pasien ?? 0);
            }

            $riUmum = (int) ($remun->jumlah_pasien_ri_umum ?? 0);
            if ($riUmum <= 0 && $docExcel->has('ri_umum')) {
                $riUmum = (int) ($docExcel->get('ri_umum')->total_pasien ?? 0);
            }

            // Raber masuk ke kategori "Pelayanan Khusus"
            $raberCount = (int) ($remun->jumlah_pasien_raber ?? 0);
            if ($raberCount <= 0) {
                $raberCount = (int) ($docExcel->get('raber')->total_pasien ?? 0)
                    + (int) ($docExcel->get('raber_icu')->total_pasien ?? 0);
            }

            $raberJasaExcel = (float) ($docExcel->get('raber')->total_jasa ?? 0)
                + (float) ($docExcel->get('raber_icu')->total_jasa ?? 0);
            $sisaJasaRanapNonRaber = max(0.0, (float) ($remun->jasa_ranap ?? 0) - $raberJasaExcel);
            if ($riUmum <= 0 && $riBpjs <= 0 && $sisaJasaRanapNonRaber > 0 && $docPelayanan->isEmpty()) {
                $riUmum = $this->hitungJumlahDariTarif($sisaJasaRanapNonRaber, 140000);
            }

            $operasi = (int) ($remun->jumlah_pasien_operasi ?? 0);
            if ($operasi <= 0 && $docExcel->has('ok')) {
                $operasi = (int) ($docExcel->get('ok')->total_pasien ?? 0);
            }
            $opMataCount = $this->hitungJumlahDariTarif((float) ($remun->jasa_operasi_mata ?? 0), 260000);
            $sisaJasaOk = max(0.0, (float) ($remun->jasa_operasi ?? 0) - (float) ($remun->jasa_operasi_mata ?? 0));
            if ($operasi <= 0 && $sisaJasaOk > 0 && $docPelayanan->isEmpty()) {
                $operasi = $this->hitungJumlahDariTarif($sisaJasaOk, 1500000);
            }
            $operasiTotal = $operasi + $opMataCount;

            $anestesi = (int) ($remun->jumlah_pasien_anestesi ?? 0);
            $eracsCount = $this->hitungJumlahDariTarif((float) ($remun->insentif_eracs ?? 0), 100000);
            if ($anestesi <= 0 && (float) ($remun->jasa_anestesi ?? 0) > 0 && $docPelayanan->isEmpty()) {
                $anestesi = max($eracsCount, $this->hitungJumlahDariTarif((float) $remun->jasa_anestesi, 300000));
            } elseif ($anestesi <= 0 && $eracsCount > 0) {
                $anestesi = $eracsCount;
            }

            $lab = $this->hitungJumlahDariTarif((float) ($remun->jasa_patologi_klinik ?? 0), 2000);
            $radiologi = $this->hitungJumlahDariTarif((float) ($remun->jasa_radiologi_xray ?? 0), 8000)
                + $this->hitungJumlahDariTarif((float) ($remun->jasa_radiologi_usg ?? 0), 50000);
            $echo = $this->hitungJumlahDariTarif((float) ($remun->jasa_ekokardiografi ?? 0), 75000);

            if ($lab <= 0 && $radiologi <= 0 && $echo <= 0 && (float) ($remun->jasa_penunjang ?? 0) > 0 && $docPelayanan->isEmpty()) {
                $lab = $this->hitungJumlahDariTarif((float) $remun->jasa_penunjang, 50000);
            }

            $docSum = $rjBpjs + $rjUmum + $riBpjs + $riUmum + $operasiTotal + $anestesi + $raberCount + $lab + $radiologi + $echo;

            // Jika dokter ini masih memakai data lama di tabel `pelayanan`, ambil kekurangannya dari `pelayanan` tanpa double-counting
            if ($docPelayanan->isNotEmpty()) {
                foreach ($docPelayanan as $pRow) {
                    $jmlP = max(0, (int) ($pRow->jumlah_tindakan ?: $pRow->jumlah_pasien));
                    if ($jmlP <= 0) {
                        continue;
                    }
                    $katMapped = $this->mapLegacyPelayananKategori((string) $pRow->jenis_tindakan, (string) $pRow->sumber_data);
                    if ($katMapped === 'RJ BPJS' && $rjBpjs === 0) {
                        $subCounts['rj_bpjs'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif ($katMapped === 'RJ Umum' && $rjUmum === 0) {
                        $subCounts['rj_umum'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif ($katMapped === 'RI BPJS' && $riBpjs === 0) {
                        $subCounts['ri_bpjs'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif ($katMapped === 'RI Umum' && $riUmum === 0) {
                        $subCounts['ri_umum'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif ($katMapped === 'Raber' && $raberCount === 0) {
                        $subCounts['raber'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif (in_array($katMapped, ['Operasi', 'Operasi Mata'], true) && $operasiTotal === 0) {
                        $subCounts['operasi'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif (in_array($katMapped, ['Anestesi', 'ERACS'], true) && $anestesi === 0) {
                        $subCounts['anestesi'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif ($katMapped === 'Patologi Klinik' && $lab === 0) {
                        $subCounts['lab'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif (in_array($katMapped, ['Radiologi X-Ray', 'Radiologi USG'], true) && $radiologi === 0) {
                        $subCounts['radiologi'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    } elseif ($katMapped === 'Ekokardiografi' && $echo === 0) {
                        $subCounts['echo'] += $jmlP;
                        $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $jmlP;
                        $docSum += $jmlP;
                    }
                }
            }

            // Fallback seeder lama jika seluruh kolom rincian 0 tetapi total_pelayanan / total_pasien > 0
            if ($docSum === 0 && ((int) ($remun->total_pelayanan ?? 0) > 0 || (int) ($remun->total_pasien ?? 0) > 0)) {
                $rjUmum = max(1, (int) ($remun->total_pelayanan ?: $remun->total_pasien));
            }

            $subCounts['rj_bpjs'] += $rjBpjs;
            $subCounts['rj_umum'] += $rjUmum;
            $subCounts['ri_bpjs'] += $riBpjs;
            $subCounts['ri_umum'] += $riUmum;
            $subCounts['operasi'] += $operasiTotal;
            $subCounts['anestesi'] += $anestesi;
            $subCounts['raber'] += $raberCount;
            $subCounts['lab'] += $lab;
            $subCounts['radiologi'] += $radiologi;
            $subCounts['echo'] += $echo;

            $addedDirect = $rjBpjs + $rjUmum + $riBpjs + $riUmum + $operasiTotal + $anestesi + $raberCount + $lab + $radiologi + $echo;
            if ($docId !== '') {
                $perPegawaiCounts[$docId] = ($perPegawaiCounts[$docId] ?? 0) + $addedDirect;
                $handledDoctors[$docId] = true;
            }
        }

        // 2. Fallback untuk dokter yang baru ada di import_remunerasi_details (belum masuk perhitungan_remunerasi)
        foreach ($excelRows as $docId => $rows) {
            $docKey = (string) $docId;
            if ($docKey !== '' && isset($handledDoctors[$docKey])) {
                continue;
            }
            foreach ($rows as $r) {
                $jmlE = max(0, (int) ($r->total_pasien ?? 0));
                if ($jmlE <= 0 && (float) ($r->total_jasa ?? 0) > 0) {
                    $jmlE = 1;
                }
                if ($r->kategori === 'rj_bpjs') $subCounts['rj_bpjs'] += $jmlE;
                elseif ($r->kategori === 'rj_umum') $subCounts['rj_umum'] += $jmlE;
                elseif ($r->kategori === 'ri_bpjs') $subCounts['ri_bpjs'] += $jmlE;
                elseif ($r->kategori === 'ri_umum') $subCounts['ri_umum'] += $jmlE;
                elseif (in_array($r->kategori, ['raber', 'raber_icu'], true)) $subCounts['raber'] += $jmlE;
                elseif ($r->kategori === 'ok') $subCounts['operasi'] += $jmlE;

                if ($docKey !== '') {
                    $perPegawaiCounts[$docKey] = ($perPegawaiCounts[$docKey] ?? 0) + $jmlE;
                }
            }
            if ($docKey !== '') {
                $handledDoctors[$docKey] = true;
            }
        }

        // 3. Fallback untuk dokter yang hanya memiliki data lama di tabel `pelayanan`
        foreach ($pelayananByDoctor as $docId => $rows) {
            $docKey = (string) $docId;
            if ($docKey !== '' && isset($handledDoctors[$docKey])) {
                continue;
            }
            foreach ($rows as $pRow) {
                $jmlP = max(0, (int) ($pRow->jumlah_tindakan ?: $pRow->jumlah_pasien));
                if ($jmlP <= 0) {
                    continue;
                }
                $katMapped = $this->mapLegacyPelayananKategori((string) $pRow->jenis_tindakan, (string) $pRow->sumber_data);
                if ($katMapped === 'RJ BPJS') $subCounts['rj_bpjs'] += $jmlP;
                elseif ($katMapped === 'RJ Umum') $subCounts['rj_umum'] += $jmlP;
                elseif ($katMapped === 'RI BPJS') $subCounts['ri_bpjs'] += $jmlP;
                elseif ($katMapped === 'RI Umum') $subCounts['ri_umum'] += $jmlP;
                elseif ($katMapped === 'Raber') $subCounts['raber'] += $jmlP;
                elseif (in_array($katMapped, ['Operasi', 'Operasi Mata'], true)) $subCounts['operasi'] += $jmlP;
                elseif (in_array($katMapped, ['Anestesi', 'ERACS'], true)) $subCounts['anestesi'] += $jmlP;
                elseif ($katMapped === 'Patologi Klinik') $subCounts['lab'] += $jmlP;
                elseif (in_array($katMapped, ['Radiologi X-Ray', 'Radiologi USG'], true)) $subCounts['radiologi'] += $jmlP;
                elseif ($katMapped === 'Ekokardiografi') $subCounts['echo'] += $jmlP;
                else $subCounts['rj_umum'] += $jmlP;

                if ($docKey !== '') {
                    $perPegawaiCounts[$docKey] = ($perPegawaiCounts[$docKey] ?? 0) + $jmlP;
                }
            }
        }

        // Tepat 5 Kategori Pelayanan sesuai spesifikasi:
        // 1) Rawat Jalan = RJ Umum + RJ BPJS
        // 2) Rawat Inap = RI Umum + RI BPJS
        // 3) Operasi
        // 4) Anestesi
        // 5) Pelayanan Khusus = Raber + Lab + Rad + Echo
        $totalRawatJalan = $subCounts['rj_umum'] + $subCounts['rj_bpjs'];
        $totalRawatInap = $subCounts['ri_umum'] + $subCounts['ri_bpjs'];
        $totalOperasi = $subCounts['operasi'];
        $totalAnestesi = $subCounts['anestesi'];
        $totalPelayananKhusus = $subCounts['raber'] + $subCounts['lab'] + $subCounts['radiologi'] + $subCounts['echo'];
        $totalPelayanan = $totalRawatJalan + $totalRawatInap + $totalOperasi + $totalAnestesi + $totalPelayananKhusus;

        $kategoriPelayanan = [
            'rawat_jalan' => [
                'kategori' => 'Rawat Jalan',
                'total' => $totalRawatJalan,
                'umum' => $subCounts['rj_umum'],
                'bpjs' => $subCounts['rj_bpjs'],
            ],
            'rawat_inap' => [
                'kategori' => 'Rawat Inap',
                'total' => $totalRawatInap,
                'umum' => $subCounts['ri_umum'],
                'bpjs' => $subCounts['ri_bpjs'],
            ],
            'operasi' => [
                'kategori' => 'Operasi',
                'total' => $totalOperasi,
            ],
            'anestesi' => [
                'kategori' => 'Anestesi',
                'total' => $totalAnestesi,
            ],
            'pelayanan_khusus' => [
                'kategori' => 'Pelayanan Khusus',
                'total' => $totalPelayananKhusus,
                'raber' => $subCounts['raber'],
                'lab' => $subCounts['lab'],
                'radiologi' => $subCounts['radiologi'],
                'echo' => $subCounts['echo'],
            ],
        ];

        $distribusiKategori = collect([
            [
                'kategori' => 'Rawat Jalan',
                'jenis_tindakan' => 'Rawat Jalan',
                'jumlah_tindakan' => $totalRawatJalan,
                'total_pelayanan' => $totalRawatJalan,
                'rincian' => [
                    'umum' => $subCounts['rj_umum'],
                    'bpjs' => $subCounts['rj_bpjs'],
                ],
            ],
            [
                'kategori' => 'Rawat Inap',
                'jenis_tindakan' => 'Rawat Inap',
                'jumlah_tindakan' => $totalRawatInap,
                'total_pelayanan' => $totalRawatInap,
                'rincian' => [
                    'umum' => $subCounts['ri_umum'],
                    'bpjs' => $subCounts['ri_bpjs'],
                ],
            ],
            [
                'kategori' => 'Operasi',
                'jenis_tindakan' => 'Operasi',
                'jumlah_tindakan' => $totalOperasi,
                'total_pelayanan' => $totalOperasi,
            ],
            [
                'kategori' => 'Anestesi',
                'jenis_tindakan' => 'Anestesi',
                'jumlah_tindakan' => $totalAnestesi,
                'total_pelayanan' => $totalAnestesi,
            ],
            [
                'kategori' => 'Pelayanan Khusus',
                'jenis_tindakan' => 'Pelayanan Khusus',
                'jumlah_tindakan' => $totalPelayananKhusus,
                'total_pelayanan' => $totalPelayananKhusus,
                'rincian' => [
                    'raber' => $subCounts['raber'],
                    'lab' => $subCounts['lab'],
                    'radiologi' => $subCounts['radiologi'],
                    'echo' => $subCounts['echo'],
                ],
            ],
        ])->sortByDesc('jumlah_tindakan')->values()->all();

        $detailStats = [
            [
                'jenis_tindakan' => 'Rawat Jalan',
                'kategori' => 'Rawat Jalan',
                'total_pelayanan' => (int) $totalRawatJalan,
                'total_pasien' => (int) $totalRawatJalan,
            ],
            [
                'jenis_tindakan' => 'Rawat Inap',
                'kategori' => 'Rawat Inap',
                'total_pelayanan' => (int) $totalRawatInap,
                'total_pasien' => (int) $totalRawatInap,
            ],
            [
                'jenis_tindakan' => 'Operasi',
                'kategori' => 'Operasi',
                'total_pelayanan' => (int) $totalOperasi,
                'total_pasien' => (int) $totalOperasi,
            ],
            [
                'jenis_tindakan' => 'Anestesi',
                'kategori' => 'Anestesi',
                'total_pelayanan' => (int) $totalAnestesi,
                'total_pasien' => (int) $totalAnestesi,
            ],
            [
                'jenis_tindakan' => 'Pelayanan Khusus',
                'kategori' => 'Pelayanan Khusus',
                'total_pelayanan' => (int) $totalPelayananKhusus,
                'total_pasien' => (int) $totalPelayananKhusus,
            ],
        ];

        return [
            'total_pelayanan' => $totalPelayanan,
            'total_pasien' => $totalPelayanan,
            'kategori_pelayanan' => $kategoriPelayanan,
            'distribusi_kategori' => $distribusiKategori,
            'detail_stats' => $detailStats,
            'per_pegawai_counts' => $perPegawaiCounts,
        ];
    }

    /**
     * Helper Tunggal Agregasi Statistik & Grafik Pelayanan (Digunakan Bersama oleh Super Admin & Ketua Remunerasi)
     */
    private function getStatistikPelayananDashboard(Request $request)
    {
        $periodeAktif = $this->resolveTargetPeriode($request);

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia'
            ], 404);
        }

        $idPeriode = (int) $periodeAktif->id_periode;

        // 1. Agregasi tepat 5 kategori pelayanan rumah sakit (Rawat Jalan, Rawat Inap, Operasi, Anestesi, Pelayanan Khusus)
        $agregasiPeriode = $this->aggregateStatistikPelayanan5Kategori($idPeriode);
        $totalPelayanan = (int) $agregasiPeriode['total_pelayanan'];
        $totalPasien = (int) $agregasiPeriode['total_pasien'];

        // 2. Agregasi metrik remunerasi & status verifikasi pada periode terpilih
        $remunPeriodeList = PerhitunganRemunerasi::with('pegawai')
            ->where('id_periode', $idPeriode)
            ->get();

        $totalJasaPelayanan = (float) $remunPeriodeList->sum(fn($r) => (float) ($r->total_bruto ?? 0) + (float) ($r->potongan_pengganti ?? 0));
        $totalRemunerasi = (float) $remunPeriodeList->sum('total_diterima');

        $countTerverifikasi = $remunPeriodeList->filter(fn($r) => in_array($r->status_perhitungan, ['terverifikasi', 'final'], true))->count();
        $countMenunggu = $remunPeriodeList->where('status_perhitungan', 'menunggu_verifikasi')->count();
        $countBelumDiajukan = $remunPeriodeList->filter(fn($r) => in_array($r->status_perhitungan, ['belum_diajukan', 'perubahan_pengajuan', 'draft'], true))->count();

        $rekapStatusVerifikasi = [
            'belum_diajukan' => $countBelumDiajukan,
            'menunggu_verifikasi' => $countMenunggu,
            'terverifikasi' => $countTerverifikasi,
            'total_perhitungan' => $remunPeriodeList->count(),
        ];

        // 3. Distribusi tindakan & remunerasi per profesi dan per unit kerja
        $perPegawaiCounts = $agregasiPeriode['per_pegawai_counts'] ?? [];
        $allPegawai = Pegawai::whereIn(
            'id_pegawai',
            array_values(array_unique(array_merge(array_keys($perPegawaiCounts), $remunPeriodeList->pluck('id_pegawai')->all())))
        )->get()->keyBy('id_pegawai');

        $remunByPegawai = $remunPeriodeList->keyBy('id_pegawai');
        $profesiAgg = [];
        $unitAgg = [];

        foreach ($allPegawai as $idPeg => $peg) {
            $prof = $peg->profesi ?: 'Lainnya';
            $unit = $peg->unit_kerja ?: 'Lainnya';
            $jmlTind = (int) ($perPegawaiCounts[$idPeg] ?? 0);
            $nomRemun = (float) ($remunByPegawai->get($idPeg)?->total_diterima ?? 0);

            if (!isset($profesiAgg[$prof])) {
                $profesiAgg[$prof] = ['profesi' => $prof, 'jumlah_tindakan' => 0, 'total_remunerasi' => 0.0];
            }
            $profesiAgg[$prof]['jumlah_tindakan'] += $jmlTind;
            $profesiAgg[$prof]['total_remunerasi'] += $nomRemun;

            if (!isset($unitAgg[$unit])) {
                $unitAgg[$unit] = ['unit_kerja' => $unit, 'jumlah_tindakan' => 0, 'total_remunerasi' => 0.0];
            }
            $unitAgg[$unit]['jumlah_tindakan'] += $jmlTind;
            $unitAgg[$unit]['total_remunerasi'] += $nomRemun;
        }

        $detailStats = collect($agregasiPeriode['detail_stats']);
        $pelayananTertinggiList = $detailStats->sortByDesc('total_pelayanan')->values();
        $pelayananTerendahList = $detailStats->sortBy('total_pelayanan')->values();
        $distribusiKategori = $agregasiPeriode['distribusi_kategori'];

        // 4. Tren Pelayanan & Remunerasi Bulanan (6 periode terakhir terurut kronologis menggunakan engine 5 kategori yang sama)
        $trenBulanan = PeriodeRemunerasi::orderBy('id_periode', 'desc')
            ->take(6)
            ->get()
            ->reverse()
            ->values()
            ->map(function ($p) {
                $agg = $this->aggregateStatistikPelayanan5Kategori((int) $p->id_periode);
                $sumRemun = (float) PerhitunganRemunerasi::where('id_periode', $p->id_periode)->sum('total_diterima');

                return [
                    'id_periode' => $p->id_periode,
                    'nama_periode' => $p->nama_periode,
                    'total_pelayanan' => (int) $agg['total_pelayanan'],
                    'rawat_jalan' => (int) $agg['kategori_pelayanan']['rawat_jalan']['total'],
                    'rawat_inap' => (int) $agg['kategori_pelayanan']['rawat_inap']['total'],
                    'operasi' => (int) $agg['kategori_pelayanan']['operasi']['total'],
                    'anestesi' => (int) $agg['kategori_pelayanan']['anestesi']['total'],
                    'pelayanan_khusus' => (int) $agg['kategori_pelayanan']['pelayanan_khusus']['total'],
                    'total_remunerasi' => $sumRemun,
                ];
            });

        $topItem = $pelayananTertinggiList->first();
        $lowItem = $pelayananTerendahList->first();

        return response()->json([
            'status' => 'success',
            'message' => 'Data dashboard pelayanan berhasil dimuat',
            'data' => [
                'periode' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                    'tanggal_mulai' => $periodeAktif->tanggal_mulai,
                    'tanggal_selesai' => $periodeAktif->tanggal_selesai,
                ],
                'periode_terpilih' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                    'tanggal_mulai' => $periodeAktif->tanggal_mulai,
                    'tanggal_selesai' => $periodeAktif->tanggal_selesai,
                ],
                'ringkasan' => [
                    'total_pelayanan' => $totalPelayanan,
                    'total_pelayanan_rumah_sakit' => $totalPelayanan,
                    'total_pasien' => $totalPasien,
                    'total_jasa_pelayanan' => $totalJasaPelayanan,
                    'total_jasa_pelayanan_format' => 'Rp ' . number_format($totalJasaPelayanan, 0, ',', '.'),
                    'total_remunerasi' => $totalRemunerasi,
                    'total_remunerasi_format' => 'Rp ' . number_format($totalRemunerasi, 0, ',', '.'),
                    'rekap_status_verifikasi' => $rekapStatusVerifikasi,
                    'total_kategori_pelayanan' => count($distribusiKategori),
                    'kategori_pelayanan' => $agregasiPeriode['kategori_pelayanan'],
                    'pelayanan_tertinggi' => $topItem ? [
                        'jenis_tindakan' => $topItem['jenis_tindakan'],
                        'kategori' => $topItem['kategori'],
                        'total' => (int) $topItem['total_pelayanan'],
                    ] : null,
                    'pelayanan_terendah' => $lowItem ? [
                        'jenis_tindakan' => $lowItem['jenis_tindakan'],
                        'kategori' => $lowItem['kategori'],
                        'total' => (int) $lowItem['total_pelayanan'],
                    ] : null,
                ],
                'kategori_pelayanan' => $agregasiPeriode['kategori_pelayanan'],
                'rekap_status_verifikasi' => $rekapStatusVerifikasi,
                'statistik_pelayanan_tertinggi' => $pelayananTertinggiList,
                'statistik_pelayanan_terendah' => $pelayananTerendahList,
                'grafik' => [
                    'labels' => $trenBulanan->pluck('nama_periode')->values(),
                    'series_tren' => $trenBulanan->pluck('total_pelayanan')->values(),
                    'series_remunerasi' => $trenBulanan->pluck('total_remunerasi')->values(),
                    'distribusi_kategori' => $distribusiKategori,
                    'kategori_pelayanan' => $agregasiPeriode['kategori_pelayanan'],
                    'distribusi_profesi' => array_values($profesiAgg),
                    'distribusi_unit' => array_values($unitAgg),
                    'tren_bulanan' => $trenBulanan,
                ],
                'grafik_pelayanan' => [
                    'labels' => $trenBulanan->pluck('nama_periode')->values(),
                    'series_total_tindakan' => $trenBulanan->pluck('total_pelayanan')->values(),
                    'distribusi_kategori' => $distribusiKategori,
                ],
            ]
        ], 200);
    }
}
