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
     * Definisi urutan kategori tindakan standar beserta pemetaan ke 5 grup layanan utama rumah sakit
     */
    private const KATEGORI_TINDAKAN_MAP = [
        'RJ Umum' => 'Rawat Jalan',
        'RJ BPJS' => 'Rawat Jalan',
        'RI Umum' => 'Rawat Inap',
        'RI BPJS' => 'Rawat Inap',
        'Raber' => 'Rawat Inap',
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
     * Tentukan periode target: gunakan id_periode dari request jika ada, atau fallback ke periode aktif / terbaru.
     * Jika $idPegawai disertakan dan periode paling baru masih kosong untuk pegawai tersebut sementara periode
     * sebelumnya sudah memiliki data perhitungan (mis. menunggu_verifikasi / terverifikasi), gunakan periode yang memiliki data.
     */
    private function resolveTargetPeriode(Request $request, ?string $idPegawai = null): ?PeriodeRemunerasi
    {
        $idPeriode = $request->query('id_periode') ?? $request->input('id_periode');
        if (!empty($idPeriode)) {
            return PeriodeRemunerasi::find($idPeriode);
        }

        $defaultPeriode = null;
        if (Schema::hasColumn('periode_remunerasi', 'status')) {
            $defaultPeriode = PeriodeRemunerasi::where('status', 'aktif')
                ->orderBy('id_periode', 'desc')
                ->first();
        }
        if (!$defaultPeriode) {
            $defaultPeriode = PeriodeRemunerasi::orderBy('id_periode', 'desc')->first();
        }

        if ($idPegawai && $defaultPeriode) {
            $hasRemunOnDefault = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
                ->where('id_periode', $defaultPeriode->id_periode)
                ->exists();
            $hasExcelOnDefault = DB::table('import_remunerasi_details')
                ->where('id_pegawai', $idPegawai)
                ->where('id_periode', $defaultPeriode->id_periode)
                ->exists();

            if (!$hasRemunOnDefault && !$hasExcelOnDefault) {
                $latestPegawaiRemun = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
                    ->orderBy('id_periode', 'desc')
                    ->first();
                if ($latestPegawaiRemun) {
                    $fallbackPeriode = PeriodeRemunerasi::find($latestPegawaiRemun->id_periode);
                    if ($fallbackPeriode) {
                        return $fallbackPeriode;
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
     * Klasifikasikan baris tabel legacy `pelayanan` ke dalam salah satu kategori standar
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
     * Engine Agregasi Tindakan & Jasa Riil dari Database (Import Excel + Komponen Manual Perhitungan + Tabel Pelayanan)
     */
    private function aggregateTindakanByPeriode(?int $idPeriode, ?string $idPegawai = null, ?PeriodeRemunerasi $periodeObj = null): array
    {
        $counts = [];
        $pasienCounts = [];
        $nominalMap = [];
        $tarifMap = [];
        foreach (array_keys(self::KATEGORI_TINDAKAN_MAP) as $kat) {
            $counts[$kat] = 0;
            $pasienCounts[$kat] = 0;
            $nominalMap[$kat] = 0.0;
            $tarifMap[$kat] = 0.0;
        }

        if (!$idPeriode) {
            $emptyItems = collect(array_keys(self::KATEGORI_TINDAKAN_MAP))
                ->map(fn($kat) => [
                    'kategori' => $kat,
                    'jumlah' => 0,
                    'total_tarif' => 0,
                    'nominal_jasa' => 0,
                ])
                ->values()
                ->all();

            return [
                'items' => $emptyItems,
                'daftar_tindakan' => [],
                'detail_stats' => [],
                'distribusi_grup' => [
                    ['kategori' => 'Rawat Jalan', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Rawat Inap', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Operasi', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Anestesi', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Pelayanan Khusus', 'jumlah_tindakan' => 0],
                ],
                'per_pegawai_counts' => [],
                'total_tindakan' => 0,
                'total_pasien' => 0,
            ];
        }

        $tanggalDefault = $periodeObj?->tanggal_selesai ?? now()->toDateString();
        $daftarTindakan = [];
        $perPegawaiCounts = [];

        // 1. Agregasi Data Excel dari tabel import_remunerasi_details
        $excelRows = DB::table('import_remunerasi_details')
            ->where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->select(
                'id_pegawai',
                'kategori',
                DB::raw('SUM(jumlah_pasien) as total_pasien'),
                DB::raw('SUM(total_tarif) as sum_tarif'),
                DB::raw('SUM(nominal_jasa) as total_jasa'),
                DB::raw('MAX(created_at) as last_created')
            )
            ->groupBy('id_pegawai', 'kategori')
            ->get();

        $pegawaiWithExcelOk = [];
        $labelExcelMap = [
            'rj_umum' => ['kat' => 'RJ Umum', 'rumus' => '17% × Tarif Excel'],
            'rj_bpjs' => ['kat' => 'RJ BPJS', 'rumus' => '17% × Tarif Excel'],
            'ri_umum' => ['kat' => 'RI Umum', 'rumus' => '7% × Tarif Excel'],
            'ri_bpjs' => ['kat' => 'RI BPJS', 'rumus' => '7% × Tarif Excel'],
            'raber' => ['kat' => 'Raber', 'rumus' => 'Nominal Akhir Excel'],
            'raber_icu' => ['kat' => 'Raber', 'rumus' => 'Nominal Akhir Excel'],
            'ok' => ['kat' => 'Operasi', 'rumus' => '15% × Tarif Operasi'],
        ];

        foreach ($excelRows as $row) {
            if (!isset($labelExcelMap[$row->kategori])) {
                continue;
            }

            $katLabel = $labelExcelMap[$row->kategori]['kat'];
            $rumusLabel = $labelExcelMap[$row->kategori]['rumus'];
            $jml = max(0, (int) $row->total_pasien);
            $jasa = (float) ($row->total_jasa ?? 0);
            $tarif = (float) ($row->sum_tarif ?? 0);

            if ($jml === 0 && $jasa > 0) {
                $jml = 1;
            }

            $counts[$katLabel] += $jml;
            $pasienCounts[$katLabel] += $jml;
            $nominalMap[$katLabel] += $jasa;
            $tarifMap[$katLabel] += $tarif;

            if (!empty($row->id_pegawai)) {
                $perPegawaiCounts[$row->id_pegawai] = ($perPegawaiCounts[$row->id_pegawai] ?? 0) + $jml;
                if ($row->kategori === 'ok' && $jml > 0) {
                    $pegawaiWithExcelOk[$row->id_pegawai] = true;
                }
            }

            if ($idPegawai !== null && ($jml > 0 || $jasa > 0)) {
                $tgl = !empty($row->last_created) ? substr((string) $row->last_created, 0, 10) : $tanggalDefault;
                $daftarTindakan[] = [
                    'nama_tindakan' => $katLabel,
                    'sumber' => 'Data Excel',
                    'tanggal' => $tgl,
                    'jumlah_tindakan' => $jml,
                    'satuan' => $katLabel === 'Operasi' ? 'tindakan' : 'pasien',
                    'tarif_dasar' => $tarif > 0 ? $tarif : $jasa,
                    'rumus' => $rumusLabel,
                    'jasa_pelayanan' => $jasa,
                    'total' => $jasa,
                    'total_format' => 'Rp ' . number_format($jasa, 0, ',', '.'),
                ];
            }
        }

        // Cek jumlah tindakan pelayanan per pegawai (untuk fallback dokter yang tidak ada di import_remunerasi_details)
        $pelayananRowsAll = Pelayanan::where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->get();

        $anestesiPelayananMap = $pelayananRowsAll
            ->filter(fn($p) => str_contains(strtolower($p->sumber_data . ' ' . $p->jenis_tindakan), 'anestesi'))
            ->groupBy('id_pegawai')
            ->map(fn($grp) => (int) $grp->sum('jumlah_tindakan'));

        // 2. Agregasi Komponen Manual & Fallback dari tabel perhitungan_remunerasi
        $remunRows = PerhitunganRemunerasi::where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->get();

        foreach ($remunRows as $remun) {
            $tglRemun = $remun->tanggal_perhitungan ?: $tanggalDefault;
            $addedForDoctor = 0;

            $manualDefs = [
                ['kat' => 'IGD', 'val' => (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0), 'rate' => 350000, 'satuan' => 'shift', 'rumus' => 'Jumlah shift × Rp 350.000'],
                ['kat' => 'ERACS', 'val' => (float) ($remun->insentif_eracs ?? 0), 'rate' => 100000, 'satuan' => 'tindakan', 'rumus' => 'Jumlah tindakan × Rp 100.000'],
                ['kat' => 'Radiologi X-Ray', 'val' => (float) ($remun->jasa_radiologi_xray ?? 0), 'rate' => 8000, 'satuan' => 'pasien', 'rumus' => 'Jumlah pasien × Rp 8.000'],
                ['kat' => 'Radiologi USG', 'val' => (float) ($remun->jasa_radiologi_usg ?? 0), 'rate' => 50000, 'satuan' => 'pasien', 'rumus' => 'Jumlah pasien × Rp 50.000'],
                ['kat' => 'Patologi Klinik', 'val' => (float) ($remun->jasa_patologi_klinik ?? 0), 'rate' => 2000, 'satuan' => 'tindakan', 'rumus' => 'Jumlah tindakan × Rp 2.000'],
                ['kat' => 'Ekokardiografi', 'val' => (float) ($remun->jasa_ekokardiografi ?? 0), 'rate' => 75000, 'satuan' => 'pasien', 'rumus' => 'Jumlah pasien × Rp 75.000'],
                ['kat' => 'Operasi Mata', 'val' => (float) ($remun->jasa_operasi_mata ?? 0), 'rate' => 260000, 'satuan' => 'tindakan', 'rumus' => 'Jumlah tindakan × Rp 260.000'],
            ];

            foreach ($manualDefs as $mDef) {
                if ($mDef['val'] > 0) {
                    $jmlM = $this->hitungJumlahDariTarif($mDef['val'], $mDef['rate']);
                    $counts[$mDef['kat']] += $jmlM;
                    $pasienCounts[$mDef['kat']] += $jmlM;
                    $nominalMap[$mDef['kat']] += $mDef['val'];
                    $tarifMap[$mDef['kat']] += $mDef['rate'];
                    $addedForDoctor += $jmlM;

                    if ($idPegawai !== null) {
                        $daftarTindakan[] = [
                            'nama_tindakan' => $mDef['kat'],
                            'sumber' => 'Tambahan Manual',
                            'tanggal' => $tglRemun,
                            'jumlah_tindakan' => $jmlM,
                            'satuan' => $mDef['satuan'],
                            'tarif_dasar' => $mDef['rate'],
                            'rumus' => $mDef['rumus'],
                            'jasa_pelayanan' => $mDef['val'],
                            'total' => $mDef['val'],
                            'total_format' => 'Rp ' . number_format($mDef['val'], 0, ',', '.'),
                        ];
                    }
                }
            }

            // Anestesi
            $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
            if ($jasaAnestesi > 0) {
                $jmlAnestesi = isset($anestesiPelayananMap[$remun->id_pegawai]) && $anestesiPelayananMap[$remun->id_pegawai] > 0
                    ? (int) $anestesiPelayananMap[$remun->id_pegawai]
                    : $this->hitungJumlahDariTarif($jasaAnestesi, 300000);
                $tarifDasarAnestesi = round($jasaAnestesi / 0.06);

                $counts['Anestesi'] += $jmlAnestesi;
                $pasienCounts['Anestesi'] += $jmlAnestesi;
                $nominalMap['Anestesi'] += $jasaAnestesi;
                $tarifMap['Anestesi'] += $tarifDasarAnestesi;
                $addedForDoctor += $jmlAnestesi;

                if ($idPegawai !== null) {
                    $daftarTindakan[] = [
                        'nama_tindakan' => 'Anestesi',
                        'sumber' => 'Tambahan Manual',
                        'tanggal' => $tglRemun,
                        'jumlah_tindakan' => $jmlAnestesi,
                        'satuan' => 'tindakan',
                        'tarif_dasar' => $tarifDasarAnestesi,
                        'rumus' => '(15% × 40%) × Tarif Operasi',
                        'jasa_pelayanan' => $jasaAnestesi,
                        'total' => $jasaAnestesi,
                        'total_format' => 'Rp ' . number_format($jasaAnestesi, 0, ',', '.'),
                    ];
                }
            }

            // Fallback Operasi OK jika tidak ada baris ok di import_remunerasi_details namun jasa_operasi > jasa_operasi_mata
            $jasaOpMata = (float) ($remun->jasa_operasi_mata ?? 0);
            $sisaJasaOk = max(0.0, (float) ($remun->jasa_operasi ?? 0) - $jasaOpMata);
            $doctorOpPelayanan = (int) $pelayananRowsAll
                ->where('id_pegawai', $remun->id_pegawai)
                ->filter(fn($p) => $this->mapLegacyPelayananKategori((string) $p->jenis_tindakan, (string) $p->sumber_data) === 'Operasi')
                ->sum('jumlah_tindakan');

            if ($sisaJasaOk > 0 && empty($pegawaiWithExcelOk[$remun->id_pegawai])) {
                $jmlOkFallback = $doctorOpPelayanan > 0
                    ? $doctorOpPelayanan
                    : $this->hitungJumlahDariTarif($sisaJasaOk, 1500000);
                $tarifDasarOk = round($sisaJasaOk / 0.15);

                $counts['Operasi'] += $jmlOkFallback;
                $pasienCounts['Operasi'] += $jmlOkFallback;
                $nominalMap['Operasi'] += $sisaJasaOk;
                $tarifMap['Operasi'] += $tarifDasarOk;
                $addedForDoctor += $jmlOkFallback;
                $pegawaiWithExcelOk[$remun->id_pegawai] = true;

                if ($idPegawai !== null) {
                    $daftarTindakan[] = [
                        'nama_tindakan' => 'Operasi (OK)',
                        'sumber' => 'Tambahan Manual',
                        'tanggal' => $tglRemun,
                        'jumlah_tindakan' => $jmlOkFallback,
                        'satuan' => 'tindakan',
                        'tarif_dasar' => $tarifDasarOk,
                        'rumus' => '15% × Tarif Operasi',
                        'jasa_pelayanan' => $sisaJasaOk,
                        'total' => $sisaJasaOk,
                        'total_format' => 'Rp ' . number_format($sisaJasaOk, 0, ',', '.'),
                    ];
                }
            }

            // Fallback Rajal / Ranap jika periode tersebut tidak punya baris Excel untuk dokter ini
            $hasDoctorExcel = $excelRows->where('id_pegawai', $remun->id_pegawai)->isNotEmpty();
            $doctorPelayananRows = $pelayananRowsAll->where('id_pegawai', $remun->id_pegawai);

            if (!$hasDoctorExcel && $doctorPelayananRows->isEmpty()) {
                if ((float) ($remun->jasa_rajal ?? 0) > 0) {
                    $jRajal = (float) $remun->jasa_rajal;
                    $estRajal = $this->hitungJumlahDariTarif($jRajal, 170000);
                    $counts['RJ Umum'] += $estRajal;
                    $pasienCounts['RJ Umum'] += $estRajal;
                    $nominalMap['RJ Umum'] += $jRajal;
                    $addedForDoctor += $estRajal;

                    if ($idPegawai !== null) {
                        $daftarTindakan[] = [
                            'nama_tindakan' => 'RJ Umum',
                            'sumber' => 'Perhitungan Remunerasi',
                            'tanggal' => $tglRemun,
                            'jumlah_tindakan' => $estRajal,
                            'satuan' => 'pasien',
                            'tarif_dasar' => round($jRajal / 0.17),
                            'rumus' => '17% × Tarif Pelayanan',
                            'jasa_pelayanan' => $jRajal,
                            'total' => $jRajal,
                            'total_format' => 'Rp ' . number_format($jRajal, 0, ',', '.'),
                        ];
                    }
                }
                if ((float) ($remun->jasa_ranap ?? 0) > 0) {
                    $jRanap = (float) $remun->jasa_ranap;
                    $estRanap = $this->hitungJumlahDariTarif($jRanap, 140000);
                    $counts['RI Umum'] += $estRanap;
                    $pasienCounts['RI Umum'] += $estRanap;
                    $nominalMap['RI Umum'] += $jRanap;
                    $addedForDoctor += $estRanap;

                    if ($idPegawai !== null) {
                        $daftarTindakan[] = [
                            'nama_tindakan' => 'RI Umum',
                            'sumber' => 'Perhitungan Remunerasi',
                            'tanggal' => $tglRemun,
                            'jumlah_tindakan' => $estRanap,
                            'satuan' => 'pasien',
                            'tarif_dasar' => round($jRanap / 0.07),
                            'rumus' => '7% × Tarif Pelayanan',
                            'jasa_pelayanan' => $jRanap,
                            'total' => $jRanap,
                            'total_format' => 'Rp ' . number_format($jRanap, 0, ',', '.'),
                        ];
                    }
                }
            }

            if (!empty($remun->id_pegawai)) {
                $perPegawaiCounts[$remun->id_pegawai] = ($perPegawaiCounts[$remun->id_pegawai] ?? 0) + $addedForDoctor;
            }
        }

        // 3. Penggabungan Aman dari Tabel Transaksi `pelayanan` (tanpa double-counting terhadap kategori Excel yang sudah dihitung)
        $excelPegawaiIds = $excelRows->pluck('id_pegawai')->filter()->unique()->all();
        $legacyRawStats = [];

        foreach ($pelayananRowsAll as $pRow) {
            if (in_array($pRow->id_pegawai, $excelPegawaiIds, true)) {
                continue;
            }

            $katMapped = $this->mapLegacyPelayananKategori((string) $pRow->jenis_tindakan, (string) $pRow->sumber_data);
            // Jangan gandakan Operasi / Anestesi jika sudah dihitung dari perhitungan_remunerasi di atas
            if ($katMapped === 'Operasi' && !empty($pegawaiWithExcelOk[$pRow->id_pegawai])) {
                continue;
            }
            if ($katMapped === 'Anestesi' && $remunRows->where('id_pegawai', $pRow->id_pegawai)->where('jasa_anestesi', '>', 0)->isNotEmpty()) {
                continue;
            }

            $jmlTindakan = (int) ($pRow->jumlah_tindakan ?? 0);
            $jmlPasien = (int) ($pRow->jumlah_pasien ?? $jmlTindakan);
            $remunDoc = $remunRows->firstWhere('id_pegawai', $pRow->id_pegawai);
            $jasaPelRow = 0.0;
            if ($remunDoc) {
                if (in_array($katMapped, ['RJ Umum', 'RJ BPJS'], true)) {
                    $jasaPelRow = (float) ($remunDoc->jasa_rajal ?? 0);
                } elseif (in_array($katMapped, ['RI Umum', 'RI BPJS', 'Raber'], true)) {
                    $jasaPelRow = (float) ($remunDoc->jasa_ranap ?? 0);
                }
            }

            $counts[$katMapped] = ($counts[$katMapped] ?? 0) + $jmlTindakan;
            $pasienCounts[$katMapped] = ($pasienCounts[$katMapped] ?? 0) + $jmlPasien;
            $nominalMap[$katMapped] = ($nominalMap[$katMapped] ?? 0.0) + $jasaPelRow;

            if (!empty($pRow->id_pegawai)) {
                $perPegawaiCounts[$pRow->id_pegawai] = ($perPegawaiCounts[$pRow->id_pegawai] ?? 0) + $jmlTindakan;
            }

            if ($idPegawai !== null && $jmlTindakan > 0) {
                $daftarTindakan[] = [
                    'nama_tindakan' => $pRow->jenis_tindakan ?: $katMapped,
                    'sumber' => $pRow->sumber_data ?: 'Pelayanan Medis',
                    'tanggal' => $pRow->tanggal_pelayanan ?: $tanggalDefault,
                    'jumlah_tindakan' => $jmlTindakan,
                    'satuan' => 'tindakan',
                    'tarif_dasar' => $jasaPelRow,
                    'rumus' => 'Rekap Pelayanan Tervalidasi',
                    'jasa_pelayanan' => $jasaPelRow,
                    'total' => $jasaPelRow,
                    'total_format' => 'Rp ' . number_format($jasaPelRow, 0, ',', '.'),
                ];
            }

            $rawKey = $pRow->jenis_tindakan . '|' . $pRow->sumber_data;
            if (!isset($legacyRawStats[$rawKey])) {
                $legacyRawStats[$rawKey] = [
                    'jenis_tindakan' => $pRow->jenis_tindakan,
                    'kategori' => $pRow->sumber_data,
                    'total_pelayanan' => 0,
                    'total_pasien' => 0,
                ];
            }
            $legacyRawStats[$rawKey]['total_pelayanan'] += $jmlTindakan;
            $legacyRawStats[$rawKey]['total_pasien'] += $jmlPasien;
        }

        // Susun items per kategori
        $items = [];
        $detailStats = [];
        $grupSums = [
            'Rawat Jalan' => 0,
            'Rawat Inap' => 0,
            'Operasi' => 0,
            'Anestesi' => 0,
            'Pelayanan Khusus' => 0,
        ];

        foreach (self::KATEGORI_TINDAKAN_MAP as $namaKategori => $grupUtama) {
            $jumlah = (int) ($counts[$namaKategori] ?? 0);
            $pasien = (int) ($pasienCounts[$namaKategori] ?? 0);
            $nominal = (float) ($nominalMap[$namaKategori] ?? 0.0);
            $tarif = (float) ($tarifMap[$namaKategori] ?? 0.0);

            $items[] = [
                'kategori' => $namaKategori,
                'jumlah' => $jumlah,
                'total_tarif' => $tarif,
                'nominal_jasa' => $nominal,
                'nominal_jasa_format' => 'Rp ' . number_format($nominal, 0, ',', '.'),
            ];

            $grupSums[$grupUtama] = ($grupSums[$grupUtama] ?? 0) + $jumlah;

            if ($jumlah > 0) {
                $detailStats[] = [
                    'jenis_tindakan' => $namaKategori,
                    'kategori' => $grupUtama,
                    'total_pelayanan' => $jumlah,
                    'total_pasien' => $pasien,
                    'nominal_jasa' => $nominal,
                ];
            }
        }

        if ($excelRows->isEmpty() && $remunRows->isEmpty() && !empty($legacyRawStats)) {
            $detailStats = array_values(array_filter($legacyRawStats, fn($s) => $s['total_pelayanan'] > 0));
        }

        $distribusiGrup = [];
        foreach ($grupSums as $namaGrup => $jmlGrup) {
            $distribusiGrup[] = [
                'kategori' => $namaGrup,
                'jumlah_tindakan' => (int) $jmlGrup,
            ];
        }

        return [
            'items' => $items,
            'daftar_tindakan' => $daftarTindakan,
            'detail_stats' => $detailStats,
            'distribusi_grup' => $distribusiGrup,
            'per_pegawai_counts' => $perPegawaiCounts,
            'total_tindakan' => (int) array_sum($counts),
            'total_pasien' => (int) array_sum($pasienCounts),
        ];
    }

    /**
     * Penyusun rincian lengkap remunerasi pegawai dari data aktual database (Data Excel + Tambahan Manual + Input & Rumus + Tindakan)
     */
    private function buildRincianRemunerasiPegawai(?Pegawai $pegawai, $user, ?PeriodeRemunerasi $periode): array
    {
        $identitas = $this->buildIdentitasPegawai($pegawai, $user);

        if (!$periode) {
            return [
                'sudah_terverifikasi' => false,
                'status_perhitungan' => 'belum_ada',
                'pesan_status' => 'Data periode remunerasi belum tersedia.',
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
                'rincian_remunerasi' => null,
            ];
        }

        $namaPeriode = $periode->nama_periode ?? ('Periode #' . $periode->id_periode);
        $idPegawai = $pegawai?->id_pegawai ?? ($user?->id_pegawai ?: null);

        $remun = $idPegawai
            ? PerhitunganRemunerasi::with('periode')
                ->where('id_pegawai', $idPegawai)
                ->where('id_periode', $periode->id_periode)
                ->first()
            : null;

        $excelDetails = $idPegawai
            ? DB::table('import_remunerasi_details')
                ->where('id_periode', $periode->id_periode)
                ->where('id_pegawai', $idPegawai)
                ->get()
            : collect();

        $agregasiTindakan = $idPegawai
            ? $this->aggregateTindakanByPeriode((int) $periode->id_periode, (string) $idPegawai, $periode)
            : $this->aggregateTindakanByPeriode(null);

        $hasExcel = $excelDetails->isNotEmpty();
        $rjBpjs = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $riBpjs = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $raberIcu = (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa');
        $raberRaw = (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa');
        $raberTotal = $raberRaw + $raberIcu;
        $rjUmumExcel = (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa');
        $riUmumExcel = (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa');
        $okExcelJasa = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');
        $okExcelTarif = (float) $excelDetails->where('kategori', 'ok')->sum('total_tarif');

        $jasaRajalDb = (float) ($remun->jasa_rajal ?? 0);
        $jasaRanapDb = (float) ($remun->jasa_ranap ?? 0);
        $jasaOperasiDb = (float) ($remun->jasa_operasi ?? 0);
        $jasaOpMata = (float) ($remun->jasa_operasi_mata ?? 0);

        $rjUmum = $hasExcel ? $rjUmumExcel : max(0.0, $jasaRajalDb - $rjBpjs);
        $riUmum = $hasExcel ? $riUmumExcel : max(0.0, $jasaRanapDb - $riBpjs - $raberTotal);
        $operasiOk = ($hasExcel && $okExcelJasa > 0)
            ? $okExcelJasa
            : max(0.0, $jasaOperasiDb - $jasaOpMata);

        $jasaIgd = (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0);
        $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
        $insentifEracs = (float) ($remun->insentif_eracs ?? 0);
        $jasaXray = (float) ($remun->jasa_radiologi_xray ?? 0);
        $jasaUsg = (float) ($remun->jasa_radiologi_usg ?? 0);
        $jasaPatologi = (float) ($remun->jasa_patologi_klinik ?? 0);
        $jasaEko = (float) ($remun->jasa_ekokardiografi ?? 0);
        $jasaKepantasan = (float) ($remun->penyesuaian_kepantasan ?? 0);
        $potonganPengganti = (float) ($remun->potongan_pengganti ?? 0);

        $totalBruto = (float) ($remun->total_bruto ?? ($rjUmum + $rjBpjs + $riUmum + $riBpjs + $raberTotal + $operasiOk));
        $totalPajak = (float) ($remun->total_pajak ?? 0);
        $totalDiterima = (float) ($remun->total_diterima ?? max(0.0, $totalBruto - $totalPajak));
        $totalDiterimaFormat = 'Rp ' . number_format($totalDiterima, 0, ',', '.');

        // Hitung nilai input aktual dari masing-masing komponen manual agar UI tidak menampilkan "Input: -"
        $shiftIgd = $jasaIgd > 0 ? $this->hitungJumlahDariTarif($jasaIgd, 350000) : 0;
        $inputAnestesi = $jasaAnestesi > 0 ? (float) round($jasaAnestesi / 0.06) : 0;
        $jumlahEracs = $insentifEracs > 0 ? $this->hitungJumlahDariTarif($insentifEracs, 100000) : 0;
        $jumlahXray = $jasaXray > 0 ? $this->hitungJumlahDariTarif($jasaXray, 8000) : 0;
        $jumlahUsg = $jasaUsg > 0 ? $this->hitungJumlahDariTarif($jasaUsg, 50000) : 0;
        $jumlahPatologi = $jasaPatologi > 0 ? $this->hitungJumlahDariTarif($jasaPatologi, 2000) : 0;
        $jumlahEko = $jasaEko > 0 ? $this->hitungJumlahDariTarif($jasaEko, 75000) : 0;
        $jumlahOpMata = $jasaOpMata > 0 ? $this->hitungJumlahDariTarif($jasaOpMata, 260000) : 0;
        $inputOperasiOk = $okExcelTarif > 0 ? $okExcelTarif : ($operasiOk > 0 ? (float) round($operasiOk / 0.15) : 0);

        $inputManual = [
            'shiftIgd' => $shiftIgd,
            'jumlah_shift_igd' => $shiftIgd,
            'anestesi' => $inputAnestesi,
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
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
        ];

        $dataExcelPasien = [
            'rj_umum' => ((int) ($remun->jumlah_pasien_rj_umum ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_rj_umum
                : (int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien'),
            'ri_umum' => ((int) ($remun->jumlah_pasien_ri_umum ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_ri_umum
                : (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien'),
            'ri_bpjs' => ((int) ($remun->jumlah_pasien_ri_bpjs ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_ri_bpjs
                : (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien'),
            'rj_bpjs' => ((int) ($remun->jumlah_pasien_rj_bpjs ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_rj_bpjs
                : (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien'),
            'raber' => ((int) ($remun->jumlah_pasien_raber ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_raber
                : (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien'),
            'operasi_ok' => ((int) ($remun->jumlah_pasien_operasi ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_operasi
                : (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'),
            'operasi' => ((int) ($remun->jumlah_pasien_operasi ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_operasi
                : (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'),
            'anestesi' => (int) ($remun->jumlah_pasien_anestesi ?? 0),
        ];

        $rawStatus = $remun?->status_perhitungan ?? ($hasExcel ? 'draft' : 'belum_ada');
        $isVerified = in_array($rawStatus, ['terverifikasi', 'final'], true);

        if ($isVerified) {
            $pesanStatus = "Data remunerasi periode {$namaPeriode} telah terverifikasi.";
        } elseif ($rawStatus === 'menunggu_verifikasi') {
            $pesanStatus = "Perhitungan remunerasi periode {$namaPeriode} sedang menunggu verifikasi Ketua Remunerasi.";
        } elseif (in_array($rawStatus, ['belum_diajukan', 'draft'], true)) {
            $pesanStatus = "Perhitungan remunerasi periode {$namaPeriode} telah tersimpan dan menunggu pengajuan verifikasi.";
        } else {
            $pesanStatus = "Data perhitungan remunerasi untuk periode {$namaPeriode} belum tersedia.";
        }

        $header = [
            'id_periode' => (int) $periode->id_periode,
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
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
            'jasa_kepantasan' => $jasaKepantasan,
            'input' => $inputManual,
            'penyesuaian_remunerasi' => [
                'nominal' => 0,
                'alasan' => $remun?->catatan_penyesuaian,
            ],
        ];

        $pengurangan = [
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
            'pajak_pph21' => $totalPajak,
        ];

        $hasilAkhir = [
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
            'total_diterima_format' => $totalDiterimaFormat,
        ];

        $rincian = [
            'id_periode' => (int) $periode->id_periode,
            'id_perhitungan' => (int) ($remun?->id_perhitungan ?? 0),
            'periode' => $namaPeriode,
            'total_remunerasi' => $totalDiterima,
            'total_remunerasi_format' => $totalDiterimaFormat,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'status_perhitungan' => $isVerified ? 'terverifikasi' : $rawStatus,
            'header' => $header,
            'identitas_dokter' => $identitas,
            'data_excel' => $dataExcel,
            'tambahan_manual' => $tambahanManual,
            'input_manual' => $inputManual,
            'pengurangan' => $pengurangan,
            'hasil_akhir' => $hasilAkhir,
            'daftar_tindakan' => $agregasiTindakan['daftar_tindakan'],
        ];

        return [
            'sudah_terverifikasi' => $isVerified,
            'status_perhitungan' => $isVerified ? 'terverifikasi' : $rawStatus,
            'pesan_status' => $pesanStatus,
            'identitas_dokter' => $identitas,
            'header' => $header,
            'data_excel' => $dataExcel,
            'tambahan_manual' => $tambahanManual,
            'input_manual' => $inputManual,
            'pengurangan' => $pengurangan,
            'hasil_akhir' => $hasilAkhir,
            'daftar_tindakan' => $agregasiTindakan['daftar_tindakan'],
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
        $identitas = $this->buildIdentitasPegawai($pegawai, $user);
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai;

        $periode = $this->resolveTargetPeriode($request, $idPegawai ? (string) $idPegawai : null);

        $agregasiTindakan = $idPegawai
            ? $this->aggregateTindakanByPeriode($periode?->id_periode, (string) $idPegawai, $periode)
            : $this->aggregateTindakanByPeriode(null);

        $remunEvaluated = $this->buildRincianRemunerasiPegawai($pegawai, $user, $periode);
        $isVerifiedTindakan = $remunEvaluated['sudah_terverifikasi'];

        $detailTindakan = [
            'id_periode' => $periode?->id_periode,
            'periode' => $periode?->nama_periode ?? '-',
            'total_tindakan' => $agregasiTindakan['total_tindakan'],
            'totalTindakan' => $agregasiTindakan['total_tindakan'],
            'total_pasien' => $agregasiTindakan['total_pasien'],
            'is_contoh' => false,
            'isContoh' => false,
            'items' => $agregasiTindakan['items'],
            'daftar_tindakan' => $agregasiTindakan['daftar_tindakan'],
            'status_tindakan' => [
                'tervalidasi' => $isVerifiedTindakan ? $agregasiTindakan['total_tindakan'] : 0,
                'menunggu_validasi' => !$isVerifiedTindakan ? $agregasiTindakan['total_tindakan'] : 0,
            ],
            'rincian_tindakan' => $agregasiTindakan['daftar_tindakan'],
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Tenaga Medis berhasil dimuat',
            'data' => [
                'pegawai' => $identitas,
                'periode_terpilih' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                    'tanggal_mulai' => $periode->tanggal_mulai,
                    'tanggal_selesai' => $periode->tanggal_selesai,
                ] : null,
                'detail_tindakan' => $detailTindakan,
                'sudah_terverifikasi' => $remunEvaluated['sudah_terverifikasi'],
                'status_perhitungan' => $remunEvaluated['status_perhitungan'],
                'pesan_status' => $remunEvaluated['pesan_status'],
                'rincian_remunerasi' => $remunEvaluated['rincian_remunerasi'],
            ]
        ], 200);
    }

    /**
     * Endpoint Khusus: Detail Tindakan Tenaga Medis (Data Aktual dari Database, Tanpa Dummy)
     * GET /api/user/dashboard/detail-tindakan
     */
    public function detailTindakanUser(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawaiFromRequest($request);
        $identitas = $this->buildIdentitasPegawai($pegawai, $user);
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai;

        $periode = $this->resolveTargetPeriode($request, $idPegawai ? (string) $idPegawai : null);

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia.',
            ], 404);
        }

        $agregasi = $idPegawai
            ? $this->aggregateTindakanByPeriode((int) $periode->id_periode, (string) $idPegawai, $periode)
            : $this->aggregateTindakanByPeriode(null);

        $remunEvaluated = $this->buildRincianRemunerasiPegawai($pegawai, $user, $periode);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail tindakan tenaga medis berhasil dimuat.',
            'data' => [
                'pegawai' => $identitas,
                'identitas_dokter' => $identitas,
                'periode' => [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                    'tanggal_mulai' => $periode->tanggal_mulai,
                    'tanggal_selesai' => $periode->tanggal_selesai,
                ],
                'nama_periode' => $periode->nama_periode,
                'total_tindakan' => $agregasi['total_tindakan'],
                'totalTindakan' => $agregasi['total_tindakan'],
                'total_pasien' => $agregasi['total_pasien'],
                'jumlah_kategori' => count($agregasi['items']),
                'is_contoh' => false,
                'isContoh' => false,
                'items' => $agregasi['items'],
                'rincian_kategori' => $agregasi['items'],
                'daftar_tindakan' => $agregasi['daftar_tindakan'],
                'data_excel' => $remunEvaluated['data_excel'],
                'tambahan_manual' => $remunEvaluated['tambahan_manual'],
                'input_manual' => $remunEvaluated['input_manual'],
            ],
        ], 200);
    }

    /**
     * Endpoint Khusus: Rincian Remunerasi Tenaga Medis (Data Aktual dari Database)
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
                'data' => $this->buildRincianRemunerasiPegawai($pegawai, $user, null),
            ], 404);
        }

        $remunEvaluated = $this->buildRincianRemunerasiPegawai($pegawai, $user, $periode);

        $payloadData = [
            'sudah_terverifikasi' => $remunEvaluated['sudah_terverifikasi'],
            'status_perhitungan' => $remunEvaluated['status_perhitungan'],
            'pesan_status' => $remunEvaluated['pesan_status'],
            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'tanggal_mulai' => $periode->tanggal_mulai,
                'tanggal_selesai' => $periode->tanggal_selesai,
            ],
            'pegawai' => $remunEvaluated['identitas_dokter'],
            'header' => $remunEvaluated['header'],
            'identitas_dokter' => $remunEvaluated['identitas_dokter'],
            'data_excel' => $remunEvaluated['data_excel'],
            'tambahan_manual' => $remunEvaluated['tambahan_manual'],
            'input_manual' => $remunEvaluated['input_manual'],
            'pengurangan' => $remunEvaluated['pengurangan'],
            'hasil_akhir' => $remunEvaluated['hasil_akhir'],
            'daftar_tindakan' => $remunEvaluated['daftar_tindakan'],
            'rincian_remunerasi' => $remunEvaluated['rincian_remunerasi'],
        ];

        return response()->json([
            'status' => 'success',
            'sudah_terverifikasi' => $remunEvaluated['sudah_terverifikasi'],
            'message' => $remunEvaluated['pesan_status'],
            'data' => $payloadData,
        ], 200);
    }

    /**
     * Dashboard Ketua Remunerasi (Role: ketua_remunerasi)
     */
    public function ketuaDashboard(Request $request)
    {
        return $this->getStatistikPelayananDashboard($request, 'Ketua Remunerasi');
    }

    /**
     * Dashboard Super Admin (Role: super_admin)
     */
    public function superAdminDashboard(Request $request)
    {
        return $this->getStatistikPelayananDashboard($request, 'Super Admin');
    }

    /**
     * Logika Agregasi Data Pelayanan, Remunerasi & Grafik Dinamis (Ketua Remunerasi & Super Admin)
     */
    private function getStatistikPelayananDashboard(Request $request, string $roleTitle)
    {
        $periodeAktif = $this->resolveTargetPeriode($request);

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia'
            ], 404);
        }

        $idPeriode = (int) $periodeAktif->id_periode;

        // 1. Agregasi seluruh tindakan rumah sakit pada periode terpilih
        $agregasiPeriode = $this->aggregateTindakanByPeriode($idPeriode, null, $periodeAktif);
        $totalPelayanan = (int) $agregasiPeriode['total_tindakan'];
        $totalPasien = (int) $agregasiPeriode['total_pasien'];

        // 2. Agregasi metrik remunerasi & status verifikasi pada periode terpilih
        $remunPeriodeList = PerhitunganRemunerasi::with('pegawai')
            ->where('id_periode', $idPeriode)
            ->get();

        $totalJasaPelayanan = (float) $remunPeriodeList->sum(fn($r) => (float) ($r->total_bruto ?? 0) + (float) ($r->potongan_pengganti ?? 0));
        $totalRemunerasi = (float) $remunPeriodeList->sum('total_diterima');

        $countTerverifikasi = $remunPeriodeList->filter(fn($r) => in_array($r->status_perhitungan, ['terverifikasi', 'final'], true))->count();
        $countMenunggu = $remunPeriodeList->where('status_perhitungan', 'menunggu_verifikasi')->count();
        $countBelumDiajukan = $remunPeriodeList->filter(fn($r) => in_array($r->status_perhitungan, ['belum_diajukan', 'perubahan_pengajuan'], true))->count();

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
        $distribusiKategori = $agregasiPeriode['distribusi_grup'];

        // 4. Tren Pelayanan & Remunerasi Bulanan (6 periode terakhir terurut kronologis)
        $trenBulanan = PeriodeRemunerasi::orderBy('id_periode', 'desc')
            ->take(6)
            ->get()
            ->reverse()
            ->values()
            ->map(function ($p) {
                $agg = $this->aggregateTindakanByPeriode((int) $p->id_periode, null, $p);
                $sumRemun = (float) PerhitunganRemunerasi::where('id_periode', $p->id_periode)->sum('total_diterima');

                return [
                    'id_periode' => $p->id_periode,
                    'nama_periode' => $p->nama_periode,
                    'total_pelayanan' => (int) $agg['total_tindakan'],
                    'total_remunerasi' => $sumRemun,
                ];
            });

        $topItem = $pelayananTertinggiList->first();
        $lowItem = $pelayananTerendahList->first();

        return response()->json([
            'status' => 'success',
            'message' => "Data dashboard {$roleTitle} berhasil dimuat",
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
                    'pelayanan_tertinggi' => $topItem ? [
                        'jenis_tindakan' => $topItem['jenis_tindakan'],
                        'total' => (int) $topItem['total_pelayanan'],
                    ] : null,
                    'pelayanan_terendah' => $lowItem ? [
                        'jenis_tindakan' => $lowItem['jenis_tindakan'],
                        'total' => (int) $lowItem['total_pelayanan'],
                    ] : null,
                ],
                'rekap_status_verifikasi' => $rekapStatusVerifikasi,
                'statistik_pelayanan_tertinggi' => $pelayananTertinggiList,
                'statistik_pelayanan_terendah' => $pelayananTerendahList,
                'grafik' => [
                    'labels' => $trenBulanan->pluck('nama_periode')->values(),
                    'series_tren' => $trenBulanan->pluck('total_pelayanan')->values(),
                    'series_remunerasi' => $trenBulanan->pluck('total_remunerasi')->values(),
                    'distribusi_kategori' => $distribusiKategori,
                    'distribusi_profesi' => array_values($profesiAgg),
                    'distribusi_unit' => array_values($unitAgg),
                    'tren_bulanan' => $trenBulanan,
                ],
                'grafik_pelayanan' => [
                    'labels' => $trenBulanan->pluck('nama_periode')->values(),
                    'series_total_tindakan' => $trenBulanan->pluck('total_pelayanan')->values(),
                ],
            ]
        ], 200);
    }
}
