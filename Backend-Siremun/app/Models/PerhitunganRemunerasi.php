<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PerhitunganRemunerasi extends Model
{
    protected $table = 'perhitungan_remunerasi';
    protected $primaryKey = 'id_perhitungan';

    protected $fillable = [
        'id_pegawai',
        'id_periode',
        'id_perhitungan_sebelumnya',
        'total_pelayanan',
        'total_pasien',
        'jumlah_pasien_rj_bpjs',
        'jumlah_pasien_rj_umum',
        'jumlah_pasien_ri_bpjs',
        'jumlah_pasien_ri_umum',
        'jumlah_pasien_raber',
        'jumlah_pasien_operasi',
        'jumlah_pasien_anestesi',
        'jasa_rajal',
        'jasa_ranap',
        'jasa_operasi',
        'jasa_anestesi',
        'insentif_eracs',
        'jasa_penunjang',
        'jasa_jaga_visite',
        'jasa_igd',
        'jasa_radiologi_xray',
        'jasa_radiologi_usg',
        'jasa_patologi_klinik',
        'jasa_ekokardiografi',
        'jasa_operasi_mata',
        'potongan_pengganti',
        'penyesuaian_kepantasan',
        'total_bruto',
        'total_pajak',
        'total_diterima',
        'jenis_perhitungan',
        'status_perhitungan',
        'catatan_penyesuaian',
        'tanggal_perhitungan',
    ];

    /**
     * Relasi ke data Pegawai
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    /**
     * Relasi ke Periode Remunerasi
     */
    public function periode()
    {
        return $this->belongsTo(PeriodeRemunerasi::class, 'id_periode', 'id_periode');
    }

    /**
     * Sinkronkan rincian 6 kategori utama (rj_umum, rj_bpjs, ri_umum, ri_bpjs, raber, ok)
     * ke tabel `import_remunerasi_details` untuk pasangan (id_periode, id_pegawai).
     */
    public static function syncImportDetails(
        int $idPeriode,
        Pegawai $pegawai,
        array $categories,
        ?string $uploadedBy = null
    ): void {
        if ($idPeriode <= 0 || empty($pegawai->id_pegawai)) {
            return;
        }

        // Pastikan tersedia log induk di import_remunerasi_logs untuk memenuhi foreign key id_import
        $existingLog = DB::table('import_remunerasi_logs')
            ->where('id_periode', $idPeriode)
            ->orderByDesc('id_import')
            ->first();

        if ($existingLog) {
            $idImport = (int) $existingLog->id_import;
            DB::table('import_remunerasi_logs')
                ->where('id_import', $idImport)
                ->update([
                    'status' => 'dikonfirmasi',
                    'updated_at' => now(),
                ]);
        } else {
            $idImport = (int) DB::table('import_remunerasi_logs')->insertGetId([
                'id_periode' => $idPeriode,
                'nama_file' => 'Sinkronisasi Perhitungan Remunerasi',
                'kategori_sheet' => 'RJ Umum, RJ BPJS, RI Umum, RI BPJS, Raber, OK',
                'jumlah_baris' => count($categories),
                'status' => 'dikonfirmasi',
                'uploaded_by' => $uploadedBy ?: 'Super Admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Tautkan baris import yatim (id_pegawai NULL) yang namanya persis sama dengan pegawai ini
        if (!empty($pegawai->nama_pegawai)) {
            DB::table('import_remunerasi_details')
                ->where('id_periode', $idPeriode)
                ->whereNull('id_pegawai')
                ->whereRaw('LOWER(TRIM(nama_dokter_excel)) = ?', [strtolower(trim((string) $pegawai->nama_pegawai))])
                ->update([
                    'id_pegawai' => $pegawai->id_pegawai,
                    'updated_at' => now(),
                ]);
        }

        $allowedCategories = ['rj_umum', 'rj_bpjs', 'ri_umum', 'ri_bpjs', 'raber', 'ok'];

        foreach ($allowedCategories as $kat) {
            if (!array_key_exists($kat, $categories) || !is_array($categories[$kat])) {
                continue;
            }

            $pasien = max(0, (int) ($categories[$kat]['jumlah_pasien'] ?? 0));
            $tarif = max(0.0, round((float) ($categories[$kat]['total_tarif'] ?? 0), 2));
            $jasa = max(0.0, round((float) ($categories[$kat]['nominal_jasa'] ?? 0), 2));

            // Jika kategori raber disinkronkan, konsolidasikan baris legacy raber_icu agar tidak terhitung ganda
            if ($kat === 'raber') {
                DB::table('import_remunerasi_details')
                    ->where('id_periode', $idPeriode)
                    ->where('id_pegawai', $pegawai->id_pegawai)
                    ->where('kategori', 'raber_icu')
                    ->delete();
            }

            $existingRows = DB::table('import_remunerasi_details')
                ->where('id_periode', $idPeriode)
                ->where('id_pegawai', $pegawai->id_pegawai)
                ->where('kategori', $kat)
                ->orderBy('id_detail', 'asc')
                ->get();

            if ($existingRows->isNotEmpty()) {
                $primaryId = $existingRows->first()->id_detail;
                DB::table('import_remunerasi_details')
                    ->where('id_detail', $primaryId)
                    ->update([
                        'nama_dokter_excel' => $pegawai->nama_pegawai ?: $existingRows->first()->nama_dokter_excel,
                        'jumlah_pasien' => $pasien,
                        'total_tarif' => $tarif,
                        'nominal_jasa' => $jasa,
                        'updated_at' => now(),
                    ]);

                if ($existingRows->count() > 1) {
                    $extraIds = $existingRows->slice(1)->pluck('id_detail')->all();
                    DB::table('import_remunerasi_details')
                        ->whereIn('id_detail', $extraIds)
                        ->delete();
                }
            } elseif ($pasien > 0 || $tarif > 0 || $jasa > 0) {
                DB::table('import_remunerasi_details')->insert([
                    'id_import' => $idImport,
                    'id_periode' => $idPeriode,
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_dokter_excel' => $pegawai->nama_pegawai ?: (string) $pegawai->id_pegawai,
                    'kategori' => $kat,
                    'jumlah_pasien' => $pasien,
                    'total_tarif' => $tarif,
                    'nominal_jasa' => $jasa,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Gabungkan data kolom `jasa_*` & `jumlah_pasien_*` di `perhitungan_remunerasi`
     * dengan baris-baris di `import_remunerasi_details`:
     * - Prioritaskan nilai non-nol dari `perhitungan_remunerasi` jika sudah diedit/disimpan manual.
     * - Gunakan nilai `import_remunerasi_details` jika kolom `jasa_*` / `jumlah_pasien_*` masih 0.
     */
    public static function resolveMergedDetail(?self $remun, Collection $excelDetails): array
    {
        $excelRjUmumJasa = (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa');
        $excelRjUmumTarif = (float) $excelDetails->where('kategori', 'rj_umum')->sum('total_tarif');
        $excelRjUmumPasien = (int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien');

        $excelRjBpjsJasa = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $excelRjBpjsTarif = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('total_tarif');
        $excelRjBpjsPasien = (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien');

        $excelRiUmumJasa = (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa');
        $excelRiUmumTarif = (float) $excelDetails->where('kategori', 'ri_umum')->sum('total_tarif');
        $excelRiUmumPasien = (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien');

        $excelRiBpjsJasa = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $excelRiBpjsTarif = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('total_tarif');
        $excelRiBpjsPasien = (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien');

        $excelRaberIcuJasa = (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa');
        $excelRaberRawJasa = (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa');
        $excelRaberJasa = $excelRaberRawJasa + $excelRaberIcuJasa;
        $excelRaberTarif = (float) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('total_tarif') ?: $excelRaberJasa;
        $excelRaberPasien = (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien');

        $excelOkJasa = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');
        $excelOkTarif = (float) $excelDetails->where('kategori', 'ok')->sum('total_tarif');
        $excelOkPasien = (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien');

        // 1. Merge Rawat Jalan (rj_umum + rj_bpjs vs jasa_rajal)
        $dbJasaRajal = (float) ($remun->jasa_rajal ?? 0);
        $excelRajalTotal = $excelRjUmumJasa + $excelRjBpjsJasa;
        $dbPasienRjUmum = (int) ($remun->jumlah_pasien_rj_umum ?? 0);
        $dbPasienRjBpjs = (int) ($remun->jumlah_pasien_rj_bpjs ?? 0);

        if ($dbJasaRajal > 0) {
            if (abs($dbJasaRajal - $excelRajalTotal) <= 1.0) {
                $rjUmum = $excelRjUmumJasa;
                $rjBpjs = $excelRjBpjsJasa;
            } elseif ($excelRjUmumJasa <= 0 && $dbPasienRjUmum === 0 && ($excelRjBpjsJasa > 0 || $dbPasienRjBpjs > 0)) {
                $rjBpjs = $dbJasaRajal;
                $rjUmum = 0.0;
            } elseif ($excelRjBpjsJasa > $dbJasaRajal && $excelRajalTotal > 0) {
                $ratio = $dbJasaRajal / $excelRajalTotal;
                $rjBpjs = round($excelRjBpjsJasa * $ratio, 2);
                $rjUmum = max(0.0, round($dbJasaRajal - $rjBpjs, 2));
            } else {
                $rjBpjs = $excelRjBpjsJasa;
                $rjUmum = max(0.0, round($dbJasaRajal - $rjBpjs, 2));
            }
        } else {
            $rjUmum = $excelRjUmumJasa;
            $rjBpjs = $excelRjBpjsJasa;
        }
        $jasaRajalMerged = $rjUmum + $rjBpjs;

        // 2. Merge Rawat Inap (ri_umum + ri_bpjs + raber vs jasa_ranap)
        $dbJasaRanap = (float) ($remun->jasa_ranap ?? 0);
        $excelRanapTotal = $excelRiUmumJasa + $excelRiBpjsJasa + $excelRaberJasa;
        $dbPasienRiUmum = (int) ($remun->jumlah_pasien_ri_umum ?? 0);
        $dbPasienRiBpjs = (int) ($remun->jumlah_pasien_ri_bpjs ?? 0);
        $dbPasienRaber = (int) ($remun->jumlah_pasien_raber ?? 0);

        if ($dbJasaRanap > 0) {
            if (abs($dbJasaRanap - $excelRanapTotal) <= 1.0) {
                $riUmum = $excelRiUmumJasa;
                $riBpjs = $excelRiBpjsJasa;
                $raber = $excelRaberJasa;
            } elseif (
                $excelRiUmumJasa <= 0 && $dbPasienRiUmum === 0
                && $excelRiBpjsJasa <= 0 && $dbPasienRiBpjs === 0
                && ($excelRaberJasa > 0 || $dbPasienRaber > 0)
            ) {
                $raber = $dbJasaRanap;
                $riBpjs = 0.0;
                $riUmum = 0.0;
            } elseif (
                $excelRiUmumJasa <= 0 && $dbPasienRiUmum === 0
                && $excelRaberJasa <= 0 && $dbPasienRaber === 0
                && ($excelRiBpjsJasa > 0 || $dbPasienRiBpjs > 0)
            ) {
                $riBpjs = $dbJasaRanap;
                $raber = 0.0;
                $riUmum = 0.0;
            } elseif (($excelRiBpjsJasa + $excelRaberJasa) > $dbJasaRanap && $excelRanapTotal > 0) {
                $ratio = $dbJasaRanap / $excelRanapTotal;
                $riBpjs = round($excelRiBpjsJasa * $ratio, 2);
                $raber = round($excelRaberJasa * $ratio, 2);
                $riUmum = max(0.0, round($dbJasaRanap - $riBpjs - $raber, 2));
            } else {
                $riBpjs = $excelRiBpjsJasa;
                $raber = $excelRaberJasa;
                $riUmum = max(0.0, round($dbJasaRanap - $riBpjs - $raber, 2));
            }
        } else {
            $riUmum = $excelRiUmumJasa;
            $riBpjs = $excelRiBpjsJasa;
            $raber = $excelRaberJasa;
        }
        $jasaRanapMerged = $riUmum + $riBpjs + $raber;

        // 3. Merge Operasi (OK) & Operasi Mata
        $jasaOpMata = (float) ($remun->jasa_operasi_mata ?? 0);
        $dbJasaOperasi = (float) ($remun->jasa_operasi ?? 0);
        $dbOperasiOk = max(0.0, round($dbJasaOperasi - $jasaOpMata, 2));
        $operasiOk = $dbOperasiOk > 0 ? $dbOperasiOk : $excelOkJasa;
        $jasaOperasiMerged = $operasiOk + $jasaOpMata;

        // 4. Komponen Manual di perhitungan_remunerasi
        $dbIgd = (float) ($remun->jasa_igd ?? 0);
        $dbJagaVisite = (float) ($remun->jasa_jaga_visite ?? 0);
        $jasaIgd = $dbIgd > 0 ? $dbIgd : $dbJagaVisite;
        $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
        $insentifEracs = (float) ($remun->insentif_eracs ?? 0);
        $jasaXray = (float) ($remun->jasa_radiologi_xray ?? 0);
        $jasaUsg = (float) ($remun->jasa_radiologi_usg ?? 0);
        $jasaPatologi = (float) ($remun->jasa_patologi_klinik ?? 0);
        $jasaEko = (float) ($remun->jasa_ekokardiografi ?? 0);
        $dbPenunjang = (float) ($remun->jasa_penunjang ?? 0);

        if ($dbPenunjang > 0 && ($jasaXray + $jasaUsg + $jasaPatologi + $jasaEko) <= 0) {
            $jasaPatologi = $dbPenunjang;
        }
        $jasaPenunjangMerged = $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko;

        $potonganPengganti = (float) ($remun->potongan_pengganti ?? 0);
        $penyesuaianKepantasan = (float) ($remun->penyesuaian_kepantasan ?? 0);
        $catatanPenyesuaian = $remun->catatan_penyesuaian ?? null;

        $totalBrutoDb = (float) ($remun->total_bruto ?? 0);
        $totalPajakDb = (float) ($remun->total_pajak ?? 0);
        $totalDiterimaDb = (float) ($remun->total_diterima ?? 0);

        $sumKomp = $rjUmum + $rjBpjs + $riUmum + $riBpjs + $raber + $operasiOk + $jasaOpMata
            + $jasaIgd + $jasaAnestesi + $insentifEracs + $jasaPenunjangMerged + $penyesuaianKepantasan;
        $effectiveBrutoFallback = $totalBrutoDb > 0 ? $totalBrutoDb : ($totalDiterimaDb + $totalPajakDb);

        $isLegacyFallback = false;
        if ($remun && $sumKomp <= 0 && $effectiveBrutoFallback > 0) {
            $rjUmum = $effectiveBrutoFallback;
            $jasaRajalMerged = $rjUmum;
            $isLegacyFallback = true;
        }

        $computedBruto = max(
            0.0,
            round(
                $rjUmum + $rjBpjs + $riUmum + $riBpjs + $raber + $operasiOk + $jasaOpMata
                + $jasaIgd + $jasaAnestesi + $insentifEracs + $jasaPenunjangMerged
                + $penyesuaianKepantasan - $potonganPengganti,
                2
            )
        );

        $totalBruto = $totalBrutoDb > 0 ? $totalBrutoDb : $computedBruto;
        $totalPajak = $totalPajakDb > 0 ? $totalPajakDb : ($totalBruto > 0 && !$remun ? round($totalBruto * 0.05, 2) : $totalPajakDb);
        $totalDiterima = ($remun && ($totalDiterimaDb > 0 || $totalBruto <= 0))
            ? $totalDiterimaDb
            : max(0.0, round($totalBruto - $totalPajak, 2));

        // 5. Tarif dasar tiap kategori (untuk prefill Input Manual / Detail Verifikasi)
        $tarifRjUmum = ($excelRjUmumTarif > 0 && abs($rjUmum - $excelRjUmumJasa) <= 1.0)
            ? $excelRjUmumTarif
            : ($rjUmum > 0 ? round($rjUmum / 0.17, 2) : 0.0);
        $tarifRjBpjs = ($excelRjBpjsTarif > 0 && abs($rjBpjs - $excelRjBpjsJasa) <= 1.0)
            ? $excelRjBpjsTarif
            : ($rjBpjs > 0 ? round($rjBpjs / 0.17, 2) : 0.0);
        $tarifRiUmum = ($excelRiUmumTarif > 0 && abs($riUmum - $excelRiUmumJasa) <= 1.0)
            ? $excelRiUmumTarif
            : ($riUmum > 0 ? round($riUmum / 0.07, 2) : 0.0);
        $tarifRiBpjs = ($excelRiBpjsTarif > 0 && abs($riBpjs - $excelRiBpjsJasa) <= 1.0)
            ? $excelRiBpjsTarif
            : ($riBpjs > 0 ? round($riBpjs / 0.07, 2) : 0.0);
        $tarifRaber = ($excelRaberTarif > 0 && abs($raber - $excelRaberJasa) <= 1.0)
            ? $excelRaberTarif
            : $raber;
        $tarifOk = ($excelOkTarif > 0 && abs($operasiOk - $excelOkJasa) <= 1.0)
            ? $excelOkTarif
            : ($operasiOk > 0 ? round($operasiOk / 0.15, 2) : 0.0);
        $tarifAnestesiOperator = $jasaAnestesi > 0 ? round($jasaAnestesi / 0.06, 2) : 0.0;

        // 6. Jumlah pasien / tindakan (prioritas kolom non-nol perhitungan_remunerasi -> import_remunerasi_details)
        $jmlPasienRjBpjs = $dbPasienRjBpjs > 0 ? $dbPasienRjBpjs : $excelRjBpjsPasien;
        $jmlPasienRjUmum = $dbPasienRjUmum > 0
            ? $dbPasienRjUmum
            : ($excelRjUmumPasien > 0
                ? $excelRjUmumPasien
                : ($isLegacyFallback ? max(1, (int) ($remun->total_pelayanan ?: $remun->total_pasien ?: 1)) : 0));
        $jmlPasienRiBpjs = $dbPasienRiBpjs > 0 ? $dbPasienRiBpjs : $excelRiBpjsPasien;
        $jmlPasienRiUmum = $dbPasienRiUmum > 0 ? $dbPasienRiUmum : $excelRiUmumPasien;
        $jmlPasienRaber = $dbPasienRaber > 0 ? $dbPasienRaber : $excelRaberPasien;
        $dbPasienOperasi = (int) ($remun->jumlah_pasien_operasi ?? 0);
        $jmlPasienOperasi = $dbPasienOperasi > 0 ? $dbPasienOperasi : $excelOkPasien;
        $jmlPasienAnestesi = (int) ($remun->jumlah_pasien_anestesi ?? 0);

        $jmlShiftIgd = $jasaIgd > 0 ? max(1, (int) round($jasaIgd / 350000)) : 0;
        $jmlEracs = $insentifEracs > 0 ? max(1, (int) round($insentifEracs / 100000)) : 0;
        $jmlXray = $jasaXray > 0 ? max(1, (int) round($jasaXray / 8000)) : 0;
        $jmlUsg = $jasaUsg > 0 ? max(1, (int) round($jasaUsg / 50000)) : 0;
        $jmlPatologi = $jasaPatologi > 0 ? max(1, (int) round($jasaPatologi / 2000)) : 0;
        $jmlEko = $jasaEko > 0 ? max(1, (int) round($jasaEko / 75000)) : 0;
        $jmlOpMata = $jasaOpMata > 0 ? max(1, (int) round($jasaOpMata / 260000)) : 0;

        $jumlahPasienKategori = [
            'rj_bpjs' => $jmlPasienRjBpjs,
            'rj_umum' => $jmlPasienRjUmum,
            'ri_bpjs' => $jmlPasienRiBpjs,
            'ri_umum' => $jmlPasienRiUmum,
            'raber' => $jmlPasienRaber,
            'operasi' => $jmlPasienOperasi,
            'anestesi' => $jmlPasienAnestesi,
            'igd' => $jmlShiftIgd,
            'eracs' => $jmlEracs,
            'radiologi_xray' => $jmlXray,
            'radiologi_usg' => $jmlUsg,
            'patologi_klinik' => $jmlPatologi,
            'ekokardiografi' => $jmlEko,
            'operasi_mata' => $jmlOpMata,
        ];

        $kategoriMatrix = [
            'rj_umum' => [
                'pasien' => $jmlPasienRjUmum,
                'total_tarif' => $tarifRjUmum,
                'nominal_jasa' => $rjUmum,
            ],
            'ri_umum' => [
                'pasien' => $jmlPasienRiUmum,
                'total_tarif' => $tarifRiUmum,
                'nominal_jasa' => $riUmum,
            ],
            'ri_bpjs' => [
                'pasien' => $jmlPasienRiBpjs,
                'total_tarif' => $tarifRiBpjs,
                'nominal_jasa' => $riBpjs,
            ],
            'rj_bpjs' => [
                'pasien' => $jmlPasienRjBpjs,
                'total_tarif' => $tarifRjBpjs,
                'nominal_jasa' => $rjBpjs,
            ],
            'raber' => [
                'pasien' => $jmlPasienRaber,
                'total_tarif' => $tarifRaber,
                'nominal_jasa' => $raber,
            ],
            'ok' => [
                'pasien' => $jmlPasienOperasi,
                'total_tarif' => $tarifOk,
                'nominal_jasa' => $operasiOk,
            ],
        ];

        $inputManual = [
            'rjBpjsManual' => round($tarifRjBpjs),
            'jumlahPasienRjBpjs' => $jmlPasienRjBpjs,
            'rjUmumManual' => round($tarifRjUmum),
            'jumlahPasienRjUmum' => $jmlPasienRjUmum,
            'riBpjsManual' => round($tarifRiBpjs),
            'jumlahPasienRiBpjs' => $jmlPasienRiBpjs,
            'riUmumManual' => round($tarifRiUmum),
            'jumlahPasienRiUmum' => $jmlPasienRiUmum,
            'raberManual' => round($raber),
            'jumlahPasienRaber' => $jmlPasienRaber,
            'shiftIgd' => $jmlShiftIgd,
            'jumlah_shift_igd' => $jmlShiftIgd,
            'anestesi' => round($tarifAnestesiOperator),
            'jumlahPasienAnestesi' => $jmlPasienAnestesi,
            'jumlah_pasien_anestesi' => $jmlPasienAnestesi,
            'eracs' => $jmlEracs,
            'xray' => $jmlXray,
            'jumlah_pasien_xray' => $jmlXray,
            'usg' => $jmlUsg,
            'jumlah_pasien_usg' => $jmlUsg,
            'patologi' => $jmlPatologi,
            'jumlah_tindakan_patologi' => $jmlPatologi,
            'ekokardiografi' => $jmlEko,
            'jumlah_pasien_ekokardiografi' => $jmlEko,
            'operasiMata' => $jmlOpMata,
            'jumlah_operasi_mata' => $jmlOpMata,
            'operasi' => round($tarifOk),
            'jumlahPasienOperasi' => $jmlPasienOperasi,
            'jumlah_pasien_operasi' => $jmlPasienOperasi,
            'penguranganJasa' => round($potonganPengganti),
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
        ];

        return [
            'is_legacy_fallback' => $isLegacyFallback,
            'rj_umum' => $rjUmum,
            'rj_bpjs' => $rjBpjs,
            'ri_umum' => $riUmum,
            'ri_bpjs' => $riBpjs,
            'raber_icu' => $excelRaberIcuJasa,
            'raber' => $raber,
            'operasi_ok' => $operasiOk,
            'jasa_rajal' => $jasaRajalMerged,
            'jasa_ranap' => $jasaRanapMerged,
            'jasa_operasi' => $jasaOperasiMerged,
            'jasa_operasi_mata' => $jasaOpMata,
            'jasa_igd' => $jasaIgd,
            'jasa_jaga_visite' => $jasaIgd,
            'jasa_anestesi' => $jasaAnestesi,
            'insentif_eracs' => $insentifEracs,
            'jasa_radiologi_xray' => $jasaXray,
            'jasa_radiologi_usg' => $jasaUsg,
            'jasa_patologi_klinik' => $jasaPatologi,
            'jasa_ekokardiografi' => $jasaEko,
            'jasa_penunjang' => $jasaPenunjangMerged,
            'potongan_pengganti' => $potonganPengganti,
            'penyesuaian_kepantasan' => $penyesuaianKepantasan,
            'catatan_penyesuaian' => $catatanPenyesuaian,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
            'tarif_rj_umum' => $tarifRjUmum,
            'tarif_rj_bpjs' => $tarifRjBpjs,
            'tarif_ri_umum' => $tarifRiUmum,
            'tarif_ri_bpjs' => $tarifRiBpjs,
            'tarif_raber' => $tarifRaber,
            'tarif_ok' => $tarifOk,
            'tarif_anestesi_operator' => $tarifAnestesiOperator,
            'jumlah_pasien_kategori' => $jumlahPasienKategori,
            'kategori' => $kategoriMatrix,
            'input_manual' => $inputManual,
        ];
    }
}
