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

        $periode = PeriodeRemunerasi::orderBy('tanggal_mulai', 'asc')->get($columns);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar periode berhasil dimuat',
            'data' => $periode
        ], 200);
    }

    /**
     * Helper deteksi profil Pegawai dari akun yang sedang login (beserta fallback NIK/NIP)
     */
    private function resolvePegawaiFromRequest(Request $request): ?Pegawai
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        // Jika diakses oleh super_admin / ketua_remunerasi dengan query ?id_pegawai=
        if (($user->role ?? 'user') !== 'user' && $request->filled('id_pegawai')) {
            return Pegawai::find($request->query('id_pegawai'));
        }

        $user->load('pegawai');
        $pegawai = $user->pegawai;

        if (!$pegawai && !empty($user->id_pegawai)) {
            $pegawai = Pegawai::find($user->id_pegawai);
        }

        if (!$pegawai && !empty($user->nik)) {
            $pegawai = Pegawai::where('nik', $user->nik)->first();
            if ($pegawai) {
                $user->id_pegawai = $pegawai->id_pegawai;
                $user->save();
            }
        }

        if (!$pegawai && !empty($user->nip)) {
            $pegawai = Pegawai::where('nip', $user->nip)->first();
            if ($pegawai) {
                $user->id_pegawai = $pegawai->id_pegawai;
                $user->save();
            }
        }

        return $pegawai;
    }

    /**
     * Konversi nilai rupiah komponen manual menjadi estimasi jumlah tindakan riil sesuai rumus tarif tetap SIREMUN
     */
    private function hitungJumlahDariTarif(float $nominal, float $tarifSatuan): int
    {
        if ($nominal <= 0 || $tarifSatuan <= 0) {
            return 0;
        }

        return max(1, (int) round($nominal / $tarifSatuan));
    }

    /**
     * Klasifikasikan baris tabel legacy `pelayanan` ke dalam salah satu kategori standar RingkasanTindakan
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
     * Engine Agregasi Tindakan Riil dari Database (Import Excel + Komponen Manual Perhitungan + Fallback Tabel Pelayanan)
     * - Jika $idPegawai diisi: menghitung khusus untuk 1 tenaga medis (Dashboard User & Detail Tindakan).
     * - Jika $idPegawai null: menghitung agregasi seluruh tenaga medis di rumah sakit pada periode tersebut (Dashboard Ketua & Admin).
     */
    private function aggregateTindakanByPeriode(?int $idPeriode, ?string $idPegawai = null): array
    {
        $counts = [];
        $pasienCounts = [];
        foreach (array_keys(self::KATEGORI_TINDAKAN_MAP) as $kat) {
            $counts[$kat] = 0;
            $pasienCounts[$kat] = 0;
        }

        if (!$idPeriode) {
            $emptyItems = collect(array_keys(self::KATEGORI_TINDAKAN_MAP))
                ->map(fn($kat) => ['kategori' => $kat, 'jumlah' => 0])
                ->values()
                ->all();

            return [
                'items' => $emptyItems,
                'detail_stats' => [],
                'distribusi_grup' => [
                    ['kategori' => 'Rawat Jalan', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Rawat Inap', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Operasi', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Anestesi', 'jumlah_tindakan' => 0],
                    ['kategori' => 'Pelayanan Khusus', 'jumlah_tindakan' => 0],
                ],
                'total_tindakan' => 0,
                'total_pasien' => 0,
            ];
        }

        // 1. Agregasi Data Excel dari tabel import_remunerasi_details
        $excelRows = DB::table('import_remunerasi_details')
            ->where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->select('id_pegawai', 'kategori', DB::raw('SUM(jumlah_pasien) as total_pasien'), DB::raw('SUM(nominal_jasa) as total_jasa'))
            ->groupBy('id_pegawai', 'kategori')
            ->get();

        $pegawaiWithExcelOk = [];
        foreach ($excelRows as $row) {
            $jml = max(0, (int) $row->total_pasien);
            if ($jml === 0 && (float) $row->total_jasa > 0) {
                $jml = 1;
            }

            switch ($row->kategori) {
                case 'rj_umum':
                    $counts['RJ Umum'] += $jml;
                    $pasienCounts['RJ Umum'] += $jml;
                    break;
                case 'rj_bpjs':
                    $counts['RJ BPJS'] += $jml;
                    $pasienCounts['RJ BPJS'] += $jml;
                    break;
                case 'ri_umum':
                    $counts['RI Umum'] += $jml;
                    $pasienCounts['RI Umum'] += $jml;
                    break;
                case 'ri_bpjs':
                    $counts['RI BPJS'] += $jml;
                    $pasienCounts['RI BPJS'] += $jml;
                    break;
                case 'raber':
                case 'raber_icu':
                    $counts['Raber'] += $jml;
                    $pasienCounts['Raber'] += $jml;
                    break;
                case 'ok':
                    $counts['Operasi'] += $jml;
                    $pasienCounts['Operasi'] += $jml;
                    if (!empty($row->id_pegawai) && $jml > 0) {
                        $pegawaiWithExcelOk[$row->id_pegawai] = true;
                    }
                    break;
            }
        }

        // Cek jumlah tindakan anestesi eksplisit di tabel pelayanan (jika tercatat)
        $anestesiPelayananMap = Pelayanan::where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->where(function ($q) {
                $q->where('sumber_data', 'Anestesi')
                  ->orWhere('jenis_tindakan', 'like', '%Anestesi%');
            })
            ->select('id_pegawai', DB::raw('SUM(jumlah_tindakan) as jml'))
            ->groupBy('id_pegawai')
            ->pluck('jml', 'id_pegawai');

        // 2. Agregasi Komponen Manual dari tabel perhitungan_remunerasi
        $remunRows = PerhitunganRemunerasi::where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->get();

        foreach ($remunRows as $remun) {
            $jasaIgd = (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0);
            $jmlIgd = $this->hitungJumlahDariTarif($jasaIgd, 350000);
            $counts['IGD'] += $jmlIgd;
            $pasienCounts['IGD'] += $jmlIgd;

            $jmlEracs = $this->hitungJumlahDariTarif((float) ($remun->insentif_eracs ?? 0), 100000);
            $counts['ERACS'] += $jmlEracs;
            $pasienCounts['ERACS'] += $jmlEracs;

            $jmlXray = $this->hitungJumlahDariTarif((float) ($remun->jasa_radiologi_xray ?? 0), 8000);
            $counts['Radiologi X-Ray'] += $jmlXray;
            $pasienCounts['Radiologi X-Ray'] += $jmlXray;

            $jmlUsg = $this->hitungJumlahDariTarif((float) ($remun->jasa_radiologi_usg ?? 0), 50000);
            $counts['Radiologi USG'] += $jmlUsg;
            $pasienCounts['Radiologi USG'] += $jmlUsg;

            $jmlPatologi = $this->hitungJumlahDariTarif((float) ($remun->jasa_patologi_klinik ?? 0), 2000);
            $counts['Patologi Klinik'] += $jmlPatologi;
            $pasienCounts['Patologi Klinik'] += $jmlPatologi;

            $jmlEko = $this->hitungJumlahDariTarif((float) ($remun->jasa_ekokardiografi ?? 0), 75000);
            $counts['Ekokardiografi'] += $jmlEko;
            $pasienCounts['Ekokardiografi'] += $jmlEko;

            $jasaOpMata = (float) ($remun->jasa_operasi_mata ?? 0);
            $jmlOpMata = $this->hitungJumlahDariTarif($jasaOpMata, 260000);
            $counts['Operasi Mata'] += $jmlOpMata;
            $pasienCounts['Operasi Mata'] += $jmlOpMata;

            // Anestesi: gunakan data pelayanan anestesi jika ada, atau turunkan dari jasa_anestesi
            $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
            if (isset($anestesiPelayananMap[$remun->id_pegawai]) && (int) $anestesiPelayananMap[$remun->id_pegawai] > 0) {
                $jmlAnestesi = (int) $anestesiPelayananMap[$remun->id_pegawai];
            } elseif ($jasaAnestesi > 0) {
                // Rata-rata jasa anestesi (40% dari 15% tarif OK = 6% tarif OK; misal tarif OK ~Rp 5.000.000 => Rp 300.000/tindakan)
                $jmlAnestesi = $this->hitungJumlahDariTarif($jasaAnestesi, 300000);
            } else {
                $jmlAnestesi = 0;
            }
            $counts['Anestesi'] += $jmlAnestesi;
            $pasienCounts['Anestesi'] += $jmlAnestesi;

            // Fallback Operasi OK jika tidak ada di import_remunerasi_details namun jasa_operasi > jasa_operasi_mata
            $sisaJasaOk = max(0.0, (float) ($remun->jasa_operasi ?? 0) - $jasaOpMata);
            if ($sisaJasaOk > 0 && empty($pegawaiWithExcelOk[$remun->id_pegawai])) {
                $jmlOkFallback = $this->hitungJumlahDariTarif($sisaJasaOk, 1500000);
                $counts['Operasi'] += $jmlOkFallback;
                $pasienCounts['Operasi'] += $jmlOkFallback;
            }

            // Fallback Rajal / Ranap jika periode lama tidak memiliki import_remunerasi_details sama sekali untuk dokter ini
            $hasDoctorExcel = $excelRows->where('id_pegawai', $remun->id_pegawai)->isNotEmpty();
            if (!$hasDoctorExcel) {
                $hasDoctorPelayanan = Pelayanan::where('id_periode', $idPeriode)
                    ->where('id_pegawai', $remun->id_pegawai)
                    ->exists();

                if (!$hasDoctorPelayanan) {
                    if ((float) ($remun->jasa_rajal ?? 0) > 0) {
                        $estRajal = $this->hitungJumlahDariTarif((float) $remun->jasa_rajal, 85000);
                        $counts['RJ Umum'] += $estRajal;
                        $pasienCounts['RJ Umum'] += $estRajal;
                    }
                    if ((float) ($remun->jasa_ranap ?? 0) > 0) {
                        $estRanap = $this->hitungJumlahDariTarif((float) $remun->jasa_ranap, 140000);
                        $counts['RI Umum'] += $estRanap;
                        $pasienCounts['RI Umum'] += $estRanap;
                    }
                }
            }
        }

        // 3. Fallback / Penggabungan Aman dari Tabel Legacy `pelayanan`
        // Untuk pegawai pada periode ini yang datanya hanya tercatat di tabel `pelayanan` (misal data seeder awal)
        $handledPegawaiIds = collect($excelRows->pluck('id_pegawai'))
            ->merge($remunRows->filter(function ($r) {
                return ((float) ($r->jasa_igd ?? 0) + (float) ($r->insentif_eracs ?? 0)
                    + (float) ($r->jasa_radiologi_xray ?? 0) + (float) ($r->jasa_radiologi_usg ?? 0)
                    + (float) ($r->jasa_patologi_klinik ?? 0) + (float) ($r->jasa_ekokardiografi ?? 0)
                    + (float) ($r->jasa_operasi_mata ?? 0)) > 0;
            })->pluck('id_pegawai'))
            ->filter()
            ->unique()
            ->all();

        $legacyPelayananRows = Pelayanan::where('id_periode', $idPeriode)
            ->when($idPegawai !== null, fn($q) => $q->where('id_pegawai', $idPegawai))
            ->when(!empty($handledPegawaiIds), fn($q) => $q->whereNotIn('id_pegawai', $handledPegawaiIds))
            ->get();

        $legacyRawStats = [];
        foreach ($legacyPelayananRows as $pRow) {
            $katMapped = $this->mapLegacyPelayananKategori((string) $pRow->jenis_tindakan, (string) $pRow->sumber_data);
            $jmlTindakan = (int) ($pRow->jumlah_tindakan ?? 0);
            $jmlPasien = (int) ($pRow->jumlah_pasien ?? $jmlTindakan);

            $counts[$katMapped] = ($counts[$katMapped] ?? 0) + $jmlTindakan;
            $pasienCounts[$katMapped] = ($pasienCounts[$katMapped] ?? 0) + $jmlPasien;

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

        // Susun items untuk RingkasanTindakan.tsx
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

            $items[] = [
                'kategori' => $namaKategori,
                'jumlah' => $jumlah,
            ];

            $grupSums[$grupUtama] = ($grupSums[$grupUtama] ?? 0) + $jumlah;

            if ($jumlah > 0) {
                $detailStats[] = [
                    'jenis_tindakan' => $namaKategori,
                    'kategori' => $grupUtama,
                    'total_pelayanan' => $jumlah,
                    'total_pasien' => $pasien,
                ];
            }
        }

        // Jika seluruh data berasal murni dari seeder legacy `pelayanan` (tanpa import/manual baru), gunakan label asli `jenis_tindakan` untuk grafik Ketua/Admin bila lebih spesifik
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

        $totalTindakan = (int) array_sum($counts);
        $totalPasien = (int) array_sum($pasienCounts);

        return [
            'items' => $items,
            'detail_stats' => $detailStats,
            'distribusi_grup' => $distribusiGrup,
            'total_tindakan' => $totalTindakan,
            'total_pasien' => $totalPasien,
        ];
    }

    /**
     * Helper penyusun rincian remunerasi terverifikasi (identik dengan detailRiwayatPeriode)
     */
    private function buildVerifiedRincianRemunerasi(?Pegawai $pegawai, ?PeriodeRemunerasi $periode): array
    {
        if (!$periode) {
            return [
                'sudah_terverifikasi' => false,
                'status_perhitungan' => 'belum_ada',
                'pesan_status' => 'Data periode remunerasi belum tersedia.',
                'rincian_remunerasi' => null,
            ];
        }

        $namaPeriode = $periode->nama_periode ?? ('Periode #' . $periode->id_periode);

        if (!$pegawai) {
            return [
                'sudah_terverifikasi' => false,
                'status_perhitungan' => 'belum_ada',
                'pesan_status' => 'Akun Anda belum tertaut ke data tenaga medis.',
                'rincian_remunerasi' => null,
            ];
        }

        $remun = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->where('id_periode', $periode->id_periode)
            ->first();

        if (!$remun) {
            return [
                'sudah_terverifikasi' => false,
                'status_perhitungan' => 'belum_ada',
                'pesan_status' => "Data perhitungan remunerasi untuk periode {$namaPeriode} belum tersedia.",
                'rincian_remunerasi' => null,
            ];
        }

        if ($remun->status_perhitungan !== 'terverifikasi') {
            $pesan = ($remun->status_perhitungan === 'menunggu_verifikasi')
                ? "Perhitungan remunerasi periode {$namaPeriode} sedang menunggu verifikasi Ketua Remunerasi."
                : "Perhitungan remunerasi periode {$namaPeriode} belum diverifikasi.";

            return [
                'sudah_terverifikasi' => false,
                'status_perhitungan' => $remun->status_perhitungan,
                'pesan_status' => $pesan,
                'rincian_remunerasi' => null,
            ];
        }

        $excelDetails = DB::table('import_remunerasi_details')
            ->where('id_periode', $periode->id_periode)
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->get();

        $rjUmum = (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa');
        $riUmum = (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa');
        $riBpjs = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $rjBpjs = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $raberIcu = (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa');
        $raber = (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa');

        $totalBruto = (float) ($remun->total_bruto ?? 0);
        $totalPajak = (float) ($remun->total_pajak ?? 0);
        $totalDiterima = (float) ($remun->total_diterima ?? 0);
        $totalDiterimaFormat = 'Rp ' . number_format($totalDiterima, 0, ',', '.');

        $rincian = [
            'id_periode' => (int) $periode->id_periode,
            'id_perhitungan' => (int) $remun->id_perhitungan,
            'periode' => $namaPeriode,
            'total_remunerasi' => $totalDiterima,
            'total_remunerasi_format' => $totalDiterimaFormat,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'status_perhitungan' => 'terverifikasi',
            'header' => [
                'id_periode' => (int) $periode->id_periode,
                'id_perhitungan' => (int) $remun->id_perhitungan,
                'periode' => $namaPeriode,
                'tenaga_medis' => $pegawai->nama_pegawai,
                'profesi' => $pegawai->profesi,
                'total_diterima' => $totalDiterima,
                'total_diterima_format' => $totalDiterimaFormat,
            ],
            'identitas_dokter' => [
                'id_pegawai' => $pegawai->id_pegawai,
                'nama_dokter' => $pegawai->nama_pegawai,
                'nik' => $pegawai->nik,
                'profesi' => $pegawai->profesi,
            ],
            'data_excel' => [
                'rj_umum' => $rjUmum,
                'ri_umum' => $riUmum,
                'ri_bpjs' => $riBpjs,
                'rj_bpjs' => $rjBpjs,
                'raber_icu' => $raberIcu,
                'raber' => $raber,
                'operasi_ok' => (float) max(0, ($remun->jasa_operasi ?? 0) - ($remun->jasa_operasi_mata ?? 0)),
            ],
            'tambahan_manual' => [
                'igd' => (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0),
                'anestesi' => (float) ($remun->jasa_anestesi ?? 0),
                'eracs' => (float) ($remun->insentif_eracs ?? 0),
                'radiologi_xray' => (float) ($remun->jasa_radiologi_xray ?? 0),
                'radiologi_usg' => (float) ($remun->jasa_radiologi_usg ?? 0),
                'patologi_klinik' => (float) ($remun->jasa_patologi_klinik ?? 0),
                'ekokardiografi' => (float) ($remun->jasa_ekokardiografi ?? 0),
                'operasi_mata' => (float) ($remun->jasa_operasi_mata ?? 0),
                'jasa_kepantasan' => (float) ($remun->penyesuaian_kepantasan ?? 0),
                'penyesuaian_remunerasi' => [
                    'nominal' => 0,
                    'alasan' => $remun->catatan_penyesuaian,
                ],
            ],
            'pengurangan' => [
                'pengurangan_jasa_pelayanan' => (float) ($remun->potongan_pengganti ?? 0),
                'pajak_pph21' => $totalPajak,
            ],
            'hasil_akhir' => [
                'total_bruto' => $totalBruto,
                'total_pajak' => $totalPajak,
                'total_diterima' => $totalDiterima,
                'total_diterima_format' => $totalDiterimaFormat,
            ],
        ];

        return [
            'sudah_terverifikasi' => true,
            'status_perhitungan' => 'terverifikasi',
            'pesan_status' => "Data remunerasi periode {$namaPeriode} telah terverifikasi.",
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
        $idPegawai = $pegawai?->id_pegawai ?? $user->id_pegawai;

        $idPeriodeParam = $request->query('id_periode');
        $periode = $idPeriodeParam
            ? PeriodeRemunerasi::find($idPeriodeParam)
            : PeriodeRemunerasi::orderBy('id_periode', 'desc')->first();

        // 1. Data Informasi Pegawai SIMPEG
        $infoPegawai = [
            'id_pegawai' => $idPegawai,
            'nama' => $pegawai?->nama_pegawai ?? $user->nama ?? 'Tenaga Medis',
            'nik' => $pegawai?->nik ?? $user->nik,
            'nip' => $pegawai?->nip ?? $user->nip,
            'no_hp' => $user->nomor_whatsapp,
            'email' => $user->email,
            'profesi' => $pegawai?->profesi ?? $user->profesi ?? '-',
            'jabatan' => $pegawai?->jabatan ?? 'Tenaga Medis',
            'unit_kerja' => $pegawai?->unit_kerja ?? '-',
        ];

        // 2. Data Pelayanan & Tindakan Riil Berdasarkan Periode Terpilih
        $agregasiTindakan = $idPegawai
            ? $this->aggregateTindakanByPeriode($periode?->id_periode, (string) $idPegawai)
            : $this->aggregateTindakanByPeriode(null);

        $remunPeriode = ($idPegawai && $periode)
            ? PerhitunganRemunerasi::where('id_pegawai', $idPegawai)->where('id_periode', $periode->id_periode)->first()
            : null;

        $isVerifiedTindakan = $remunPeriode && $remunPeriode->status_perhitungan === 'terverifikasi';
        $daftarTindakanLegacy = ($idPegawai && $periode)
            ? Pelayanan::where('id_pegawai', $idPegawai)->where('id_periode', $periode->id_periode)->get()
            : collect();

        $detailTindakan = [
            'id_periode' => $periode?->id_periode,
            'periode' => $periode?->nama_periode ?? '-',
            'total_tindakan' => $agregasiTindakan['total_tindakan'],
            'totalTindakan' => $agregasiTindakan['total_tindakan'],
            'total_pasien' => $agregasiTindakan['total_pasien'],
            'is_contoh' => false,
            'isContoh' => false,
            'items' => $agregasiTindakan['items'],
            'status_tindakan' => [
                'tervalidasi' => $isVerifiedTindakan
                    ? $agregasiTindakan['total_tindakan']
                    : (int) $daftarTindakanLegacy->where('status_validasi', 'valid')->sum('jumlah_tindakan'),
                'menunggu_validasi' => !$isVerifiedTindakan
                    ? $agregasiTindakan['total_tindakan']
                    : (int) $daftarTindakanLegacy->where('status_validasi', 'pending')->sum('jumlah_tindakan'),
            ],
            'rincian_tindakan' => $daftarTindakanLegacy->isNotEmpty()
                ? $daftarTindakanLegacy
                : $agregasiTindakan['items'],
        ];

        // 3. Detail Remunerasi Terverifikasi Sesuai Periode Terpilih
        $remunEvaluated = $this->buildVerifiedRincianRemunerasi($pegawai, $periode);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Tenaga Medis berhasil dimuat',
            'data' => [
                'pegawai' => $infoPegawai,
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
     * Endpoint Khusus: Detail Tindakan Tenaga Medis (Data Riil untuk RingkasanTindakan.tsx)
     * GET /api/user/dashboard/detail-tindakan
     */
    public function detailTindakanUser(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawaiFromRequest($request);
        $idPegawai = $pegawai?->id_pegawai ?? $user?->id_pegawai;

        $idPeriodeParam = $request->query('id_periode');
        $periode = $idPeriodeParam
            ? PeriodeRemunerasi::find($idPeriodeParam)
            : PeriodeRemunerasi::orderBy('id_periode', 'desc')->first();

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia.',
            ], 404);
        }

        if (!$idPegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda belum tertaut ke data tenaga medis.',
            ], 404);
        }

        $agregasi = $this->aggregateTindakanByPeriode((int) $periode->id_periode, (string) $idPegawai);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail tindakan tenaga medis berhasil dimuat.',
            'data' => [
                'pegawai' => [
                    'id_pegawai' => $idPegawai,
                    'nama_pegawai' => $pegawai?->nama_pegawai ?? $user?->nama ?? '-',
                    'nik' => $pegawai?->nik ?? $user?->nik ?? '-',
                    'nip' => $pegawai?->nip ?? $user?->nip ?? '-',
                    'profesi' => $pegawai?->profesi ?? $user?->profesi ?? '-',
                ],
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
            ],
        ], 200);
    }

    /**
     * Endpoint Khusus: Melihat Detail Remunerasi Terverifikasi dari Dashboard Tenaga Medis
     * GET /api/user/dashboard/rincian-remunerasi
     */
    public function rincianRemunerasiUser(Request $request)
    {
        $pegawai = $this->resolvePegawaiFromRequest($request);

        $idPeriodeParam = $request->query('id_periode');
        $periode = $idPeriodeParam
            ? PeriodeRemunerasi::find($idPeriodeParam)
            : PeriodeRemunerasi::orderBy('id_periode', 'desc')->first();

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'sudah_terverifikasi' => false,
                'message' => 'Data periode remunerasi tidak ditemukan.',
                'data' => [
                    'sudah_terverifikasi' => false,
                    'status_perhitungan' => 'belum_ada',
                    'pesan_status' => 'Data periode remunerasi tidak ditemukan.',
                    'rincian_remunerasi' => null,
                ]
            ], 404);
        }

        $remunEvaluated = $this->buildVerifiedRincianRemunerasi($pegawai, $periode);
        $rincian = $remunEvaluated['rincian_remunerasi'];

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
            'rincian_remunerasi' => $rincian,
        ];

        if ($remunEvaluated['sudah_terverifikasi'] && is_array($rincian)) {
            $payloadData['header'] = $rincian['header'];
            $payloadData['identitas_dokter'] = $rincian['identitas_dokter'];
            $payloadData['data_excel'] = $rincian['data_excel'];
            $payloadData['tambahan_manual'] = $rincian['tambahan_manual'];
            $payloadData['pengurangan'] = $rincian['pengurangan'];
            $payloadData['hasil_akhir'] = $rincian['hasil_akhir'];
        }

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
     * Logika Agregasi Data Pelayanan & Grafik Riil (Ketua Remunerasi & Super Admin)
     * Mengagregasi tindakan seluruh pegawai pada id_periode terpilih dari import_remunerasi_details, perhitungan_remunerasi, & pelayanan
     */
    private function getStatistikPelayananDashboard(Request $request, string $roleTitle)
    {
        $idPeriode = $request->query('id_periode');
        $periodeAktif = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia'
            ], 404);
        }

        // 1. Agregasi seluruh tindakan rumah sakit pada periode terpilih
        $agregasiPeriode = $this->aggregateTindakanByPeriode((int) $periodeAktif->id_periode, null);
        $totalPelayanan = (int) $agregasiPeriode['total_tindakan'];
        $totalPasien = (int) $agregasiPeriode['total_pasien'];

        $detailStats = collect($agregasiPeriode['detail_stats']);

        // Urutkan Tertinggi -> Terendah (digunakan oleh AdminKetuaDB.tsx & GrafikPelayanan.tsx)
        $pelayananTertinggiList = $detailStats
            ->sortByDesc('total_pelayanan')
            ->values();

        // Urutkan Terendah -> Tertinggi
        $pelayananTerendahList = $detailStats
            ->sortBy('total_pelayanan')
            ->values();

        // 2. Data Distribusi Grafik Kategori (5 Layanan Utama)
        $distribusiKategori = $agregasiPeriode['distribusi_grup'];

        // 3. Tren Pelayanan Bulanan (Grafik Multi-Periode: 6 periode terakhir terurut kronologis)
        $trenBulanan = PeriodeRemunerasi::orderBy('id_periode', 'desc')
            ->take(6)
            ->get()
            ->reverse()
            ->values()
            ->map(function ($p) {
                $agg = $this->aggregateTindakanByPeriode((int) $p->id_periode, null);
                return [
                    'id_periode' => $p->id_periode,
                    'nama_periode' => $p->nama_periode,
                    'total_pelayanan' => (int) $agg['total_tindakan'],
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
                ],
                'ringkasan' => [
                    'total_pelayanan' => $totalPelayanan,
                    'total_pelayanan_rumah_sakit' => $totalPelayanan,
                    'total_pasien' => $totalPasien,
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
                'statistik_pelayanan_tertinggi' => $pelayananTertinggiList,
                'statistik_pelayanan_terendah' => $pelayananTerendahList,
                'grafik' => [
                    'labels' => $trenBulanan->pluck('nama_periode')->values(),
                    'series_tren' => $trenBulanan->pluck('total_pelayanan')->values(),
                    'distribusi_kategori' => $distribusiKategori,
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
