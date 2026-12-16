<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;

class RemunerasiImportController extends Controller
{
    /**
     * Helper resolusi periode aktif bulan & tahun berjalan (firstOrCreate Asia/Jakarta, misal "Desember 2026")
     * secara konsisten untuk upload Excel, preview, dan simpan perhitungan
     */
    private function resolvePeriodeImport(?string $idPeriodeInput = null): ?PeriodeRemunerasi
    {
        return PeriodeRemunerasi::resolveTargetOrCurrent($idPeriodeInput);
    }

    /**
     * 1. Upload & Parse File Excel
     * - Mendukung field 'file' (tunggal dari Frontend) maupun 'files' / 'files[]' (multi-file)
     * - Mendukung format .xlsx, .xls, dan .csv dengan pesan error validasi 422 yang jelas
     * - Fallback otomatis ke id_periode aktif jika id_periode tidak dikirim Frontend
     * - BPJS & UMUM: RJ x 17%, RI x 7%
     * - OPERASI (OK): Tarif x 15%
     * - RABER (Inap & ICU): Satu file/kategori, langsung ambil nominal hasil akhir dari Excel
     */
    public function uploadExcel(Request $request)
    {
        $rawIdPeriode = $request->input('id_periode') ?? $request->query('id_periode');
        $hasExplicitPeriode = ($rawIdPeriode !== null && $rawIdPeriode !== '' && (string) $rawIdPeriode !== '0');

        $periodeTarget = $this->resolvePeriodeImport($hasExplicitPeriode ? (string) $rawIdPeriode : null);
        if (!$periodeTarget) {
            $msgPeriode = $hasExplicitPeriode
                ? 'Periode remunerasi yang dipilih (ID: ' . $rawIdPeriode . ') tidak ditemukan.'
                : 'Periode remunerasi aktif belum tersedia. Silakan buat periode remunerasi terlebih dahulu.';

            return response()->json([
                'status' => 'error',
                'message' => $msgPeriode,
                'errors' => [
                    'id_periode' => [$msgPeriode],
                ],
            ], 422);
        }

        $idPeriode = $periodeTarget->id_periode;
        $sudahAdaImport = DB::table('import_remunerasi_logs')
            ->where('id_periode', $idPeriode)
            ->exists();

        if ($sudahAdaImport) {
            $totalPerhitunganPeriode = PerhitunganRemunerasi::where('id_periode', $idPeriode)->count();
            $masihAdaBelumVerifikasi = PerhitunganRemunerasi::where('id_periode', $idPeriode)
                ->whereNotIn('status_perhitungan', ['terverifikasi', 'final'])
                ->exists();

            if ($totalPerhitunganPeriode > 0 && !$masihAdaBelumVerifikasi) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Seluruh data remunerasi pada periode ini sudah selesai diverifikasi. Silakan mulai periode Remunerasi Baru terlebih dahulu.',
                ], 422);
            }
        }

        // Kumpulkan file dari field 'files', 'file' (digunakan RemunerasiService.ts), 'excel_file', atau 'excel'
        $collectedFiles = [];
        foreach (['files', 'file', 'excel_file', 'excel'] as $fieldKey) {
            if ($request->hasFile($fieldKey)) {
                $incoming = $request->file($fieldKey);
                if (is_array($incoming)) {
                    foreach ($incoming as $f) {
                        if ($f !== null) {
                            $collectedFiles[] = $f;
                        }
                    }
                } elseif ($incoming !== null) {
                    $collectedFiles[] = $incoming;
                }
            }
        }

        if (empty($collectedFiles)) {
            $msgFileRequired = 'Minimal 1 file Excel (.xlsx, .xls, atau .csv) wajib diunggah.';
            return response()->json([
                'status' => 'error',
                'message' => $msgFileRequired,
                'errors' => [
                    'file' => [$msgFileRequired],
                    'files' => [$msgFileRequired],
                ],
            ], 422);
        }

        $allowedExtensions = ['xlsx', 'xls', 'csv'];
        $maxBytes = 20 * 1024 * 1024; // 20 MB

        foreach ($collectedFiles as $idx => $uploadedFile) {
            if (!($uploadedFile instanceof \Illuminate\Http\UploadedFile) || !$uploadedFile->isValid()) {
                $errDetail = ($uploadedFile instanceof \Illuminate\Http\UploadedFile)
                    ? $uploadedFile->getErrorMessage()
                    : 'File unggahan rusak atau melebihi batas upload server.';
                $msgInvalid = 'Gagal mengunggah file ke-' . ($idx + 1) . ': ' . $errDetail;

                return response()->json([
                    'status' => 'error',
                    'message' => $msgInvalid,
                    'errors' => ['file' => [$msgInvalid]],
                ], 422);
            }

            $originalName = $uploadedFile->getClientOriginalName();
            $ext = strtolower((string) $uploadedFile->getClientOriginalExtension());
            if ($ext === '' && str_contains($originalName, '.')) {
                $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
            }

            if (!in_array($ext, $allowedExtensions, true)) {
                $msgExt = "Format file \"{$originalName}\" tidak didukung. Format file harus berupa .xlsx, .xls, atau .csv.";
                return response()->json([
                    'status' => 'error',
                    'message' => $msgExt,
                    'errors' => ['file' => [$msgExt]],
                ], 422);
            }

            if ((int) $uploadedFile->getSize() > $maxBytes) {
                $msgSize = "Ukuran file \"{$originalName}\" melebihi batas maksimal 20 MB.";
                return response()->json([
                    'status' => 'error',
                    'message' => $msgSize,
                    'errors' => ['file' => [$msgSize]],
                ], 422);
            }
        }

        $files = $collectedFiles;
        $allPegawai = Pegawai::all();

        DB::beginTransaction();
        try {
            // Hapus/timpa data import sebelumnya pada periode ini apabila dilakukan upload ulang
            DB::table('import_remunerasi_details')->where('id_periode', $idPeriode)->delete();
            DB::table('import_remunerasi_logs')->where('id_periode', $idPeriode)->delete();

            $uploadedSummary = [];

            foreach ($files as $file) {
                $originalName = $file->getClientOriginalName();
                $spreadsheet = IOFactory::load($file->getPathname());
                $sheetNames = $spreadsheet->getSheetNames();
                $totalRowsImported = 0;

                $idImport = DB::table('import_remunerasi_logs')->insertGetId([
                    'id_periode' => $idPeriode,
                    'nama_file' => $originalName,
                    'kategori_sheet' => implode(', ', $sheetNames),
                    'jumlah_baris' => 0,
                    'status' => 'draft',
                    'uploaded_by' => $request->user()?->nama ?? $request->user()?->email ?? 'Super Admin',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($sheetNames as $sheetName) {
                    $kategori = $this->deteksiKategoriSheet($sheetName, $originalName);
                    if (!$kategori) {
                        continue;
                    }

                    $sheet = $spreadsheet->getSheetByName($sheetName);
                    $rows = $sheet->toArray(null, true, true, true);
                    if (count($rows) < 2) {
                        continue;
                    }

                    $header = array_map(fn($h) => strtolower(trim((string) $h)), $rows[1]);
                    $agregasiDokter = [];

                    for ($i = 2; $i <= count($rows); $i++) {
                        $row = $rows[$i];
                        if (empty(array_filter($row))) {
                            continue;
                        }

                        // RABER (Inap & ICU): langsung ambil nominal akhir dari Excel tanpa perkalian persentase
                        if ($kategori === 'raber') {
                            $this->parseBarisRaber($row, $header, $sheetName, $agregasiDokter);
                            $totalRowsImported++;
                            continue;
                        }

                        // Kategori RJ Umum, RI Umum, RJ BPJS, RI BPJS, OK
                        $namaDokter = $this->ambilNilaiKolom($row, $header, ['nama dokter', 'dpjp', 'nama_dokter', 'dokter']);
                        $tarif = (float) $this->ambilNilaiKolom($row, $header, ['total_tarif', 'total tarif', 'biaya', 'total_tarif ok', 'tarif', 'nominal']);

                        if (!$namaDokter || $tarif <= 0) {
                            continue;
                        }

                        $key = strtoupper(trim($namaDokter));
                        if (!isset($agregasiDokter[$key])) {
                            $agregasiDokter[$key] = [
                                'nama_asli' => trim($namaDokter),
                                'jumlah_pasien' => 0,
                                'total_tarif' => 0,
                                'nominal_jasa' => 0,
                            ];
                        }

                        $agregasiDokter[$key]['jumlah_pasien'] += 1;
                        $agregasiDokter[$key]['total_tarif'] += $tarif;
                        $totalRowsImported++;
                    }

                    foreach ($agregasiDokter as $item) {
                        $pegawaiCocok = $this->cariPegawaiByNama($item['nama_asli'], $allPegawai);
                        $nominalJasa = $this->hitungPersentaseKategori(
                            $kategori,
                            $item['total_tarif'],
                            $item['nominal_jasa'] ?? 0
                        );

                        DB::table('import_remunerasi_details')->insert([
                            'id_import' => $idImport,
                            'id_periode' => $idPeriode,
                            'id_pegawai' => $pegawaiCocok ? $pegawaiCocok->id_pegawai : null,
                            'nama_dokter_excel' => $item['nama_asli'],
                            'kategori' => $kategori,
                            'jumlah_pasien' => $item['jumlah_pasien'],
                            'total_tarif' => $item['total_tarif'],
                            'nominal_jasa' => $nominalJasa,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                DB::table('import_remunerasi_logs')
                    ->where('id_import', $idImport)
                    ->update(['jumlah_baris' => $totalRowsImported]);

                $uploadedSummary[] = [
                    'id_import' => $idImport,
                    'nama_file' => $originalName,
                    'jumlah_baris' => $totalRowsImported,
                ];
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => count($files) . ' file Excel berhasil diimport dan diproses.',
                'id_periode' => $idPeriode,
                'nama_periode' => $periodeTarget->nama_periode,
                'data' => $uploadedSummary
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memproses file Excel: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 2. Preview Data Hasil Import Excel
     */
    public function previewImport(Request $request)
    {
        $idPeriode = $request->query('id_periode') ?? $request->input('id_periode');
        $periodeAktif = $this->resolvePeriodeImport($idPeriode !== null ? (string) $idPeriode : null);

        if (!$periodeAktif) {
            return response()->json(['status' => 'error', 'message' => 'Periode tidak ditemukan.'], 404);
        }

        $sumberFiles = DB::table('import_remunerasi_logs')
            ->where('id_periode', $periodeAktif->id_periode)
            ->orderBy('created_at', 'desc')
            ->get();

        $details = DB::table('import_remunerasi_details')
            ->where('id_periode', $periodeAktif->id_periode)
            ->get();

        $allPegawai = Pegawai::all()->keyBy('id_pegawai');
        $groupedDokter = [];

        foreach ($details as $d) {
            $groupKey = $d->id_pegawai ?? strtoupper(trim($d->nama_dokter_excel));
            $pegawai = $d->id_pegawai ? ($allPegawai[$d->id_pegawai] ?? null) : null;

            if (!isset($groupedDokter[$groupKey])) {
                $groupedDokter[$groupKey] = [
                    'id_pegawai' => $d->id_pegawai,
                    'nama_dokter' => $pegawai ? $pegawai->nama_pegawai : $d->nama_dokter_excel,
                    'nik' => $pegawai ? $pegawai->nik : '-',
                    'profesi' => $pegawai ? $pegawai->profesi : 'Dokter Spesialis',
                    'kategori' => [
                        'rj_umum' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'ri_umum' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'ri_bpjs' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'rj_bpjs' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'raber' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'ok' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                    ]
                ];
            }

            // Gabungkan raber_icu lama ke kategori raber jika masih ada data lama
            $kat = ($d->kategori === 'raber_icu') ? 'raber' : $d->kategori;
            if (isset($groupedDokter[$groupKey]['kategori'][$kat])) {
                $groupedDokter[$groupKey]['kategori'][$kat]['pasien'] += (int) $d->jumlah_pasien;
                $groupedDokter[$groupKey]['kategori'][$kat]['total_tarif'] += (float) $d->total_tarif;
                $groupedDokter[$groupKey]['kategori'][$kat]['nominal_jasa'] += (float) $d->nominal_jasa;
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data preview import Excel berhasil dimuat',
            'data' => [
                'periode' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                ],
                'ringkasan_import' => [
                    'total_file' => $sumberFiles->count(),
                    'tanggal_import' => $sumberFiles->first()->created_at ?? null,
                    'total_data_baris' => $sumberFiles->sum('jumlah_baris'),
                    'sumber_files' => $sumberFiles
                ],
                'data_import' => array_values($groupedDokter)
            ]
        ], 200);
    }

    /**
     * 3. Simpan Input Manual + Excel ke Tabel Perhitungan Remunerasi
     * Status disimpan sebagai 'belum_diajukan' agar konsisten dengan alur Super Admin
     */
    public function simpanPerhitunganLengkap(Request $request)
    {
        if (!$request->filled('id_periode') || (string) $request->input('id_periode') === '0') {
            $fallbackPeriode = $this->resolvePeriodeImport(null);
            if ($fallbackPeriode) {
                $request->merge(['id_periode' => $fallbackPeriode->id_periode]);
            }
        }

        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'items' => 'required|array|min:1',
            'items.*.id_pegawai' => 'required|exists:pegawai,id_pegawai',
            'items.*.tarif_rj_bpjs' => 'nullable|numeric|min:0',
            'items.*.tarif_rj_umum' => 'nullable|numeric|min:0',
            'items.*.tarif_ri_bpjs' => 'nullable|numeric|min:0',
            'items.*.tarif_ri_umum' => 'nullable|numeric|min:0',
            'items.*.nominal_raber' => 'nullable|numeric|min:0',
            'items.*.tarif_ok' => 'nullable|numeric|min:0',
            'items.*.pengurangan_jasa' => 'nullable|numeric|min:0',
            'items.*.jumlah_pasien_rj_bpjs' => 'nullable|integer|min:0',
            'items.*.jumlah_pasien_rj_umum' => 'nullable|integer|min:0',
            'items.*.jumlah_pasien_ri_bpjs' => 'nullable|integer|min:0',
            'items.*.jumlah_pasien_ri_umum' => 'nullable|integer|min:0',
            'items.*.jumlah_pasien_raber' => 'nullable|integer|min:0',
            'items.*.jumlah_pasien_operasi' => 'nullable|integer|min:0',
            'items.*.jumlah_pasien_anestesi' => 'nullable|integer|min:0',
            'ajukan_langsung' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $idPeriode = $request->id_periode;
        // Default status: belum_diajukan (kecuali FE eksplisit mengirim ajukan_langsung = true)
        $statusTarget = $request->boolean('ajukan_langsung', false) ? 'menunggu_verifikasi' : 'belum_diajukan';

        DB::beginTransaction();
        try {
            $hasilSimpan = [];

            foreach ($request->items as $item) {
                $idPegawai = $item['id_pegawai'];
                $pegawai = Pegawai::find($idPegawai);

                // A. Akumulasi Jasa dari Excel
                $excelDetails = DB::table('import_remunerasi_details')
                    ->where('id_periode', $idPeriode)
                    ->where('id_pegawai', $idPegawai)
                    ->get();

                $totalPasienExcel = (int) $excelDetails->sum('jumlah_pasien');
                // RJ (BPJS & UMUM) = 17% (gunakan inputan gabungan jika dikirim, atau fallback ke Excel)
                $jasaRjBpjs = array_key_exists('tarif_rj_bpjs', $item) && $item['tarif_rj_bpjs'] !== null
                    ? ((float) $item['tarif_rj_bpjs']) * 0.17
                    : (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
                $jasaRjUmum = array_key_exists('tarif_rj_umum', $item) && $item['tarif_rj_umum'] !== null
                    ? ((float) $item['tarif_rj_umum']) * 0.17
                    : (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa');
                $jasaRajal = $jasaRjBpjs + $jasaRjUmum;

                // RI (BPJS & UMUM = 7%) + RABER (langsung nilai akhir) (gunakan inputan gabungan jika dikirim, atau fallback ke Excel)
                $jasaRiBpjs = array_key_exists('tarif_ri_bpjs', $item) && $item['tarif_ri_bpjs'] !== null
                    ? ((float) $item['tarif_ri_bpjs']) * 0.07
                    : (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
                $jasaRiUmum = array_key_exists('tarif_ri_umum', $item) && $item['tarif_ri_umum'] !== null
                    ? ((float) $item['tarif_ri_umum']) * 0.07
                    : (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa');
                $jasaRaber = array_key_exists('nominal_raber', $item) && $item['nominal_raber'] !== null
                    ? (float) $item['nominal_raber']
                    : (float) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('nominal_jasa');
                $jasaRanap = $jasaRiBpjs + $jasaRiUmum + $jasaRaber;

                // OPERASI (OK) = 15% (Excel + input manual)
                $tarifOkManual = (float) ($item['tarif_ok'] ?? $item['operasi'] ?? 0);
                $jasaOperasi = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa')
                    + ($tarifOkManual * 0.15);

                // B. Perhitungan Input Manual (Sesuai Note Perbaikan)
                // 1. Anestesi: (Tarif OK Dokter Operator Bedah x 15%) x 40%
                $tarifOkOperator = (float) ($item['tarif_ok_operator'] ?? $item['nilai_operator'] ?? 0);
                $jasaAnestesi = ($tarifOkOperator * 0.15) * 0.40;

                // 2. ERACS: 100.000 x jumlah eracs
                $tindakanEracs = (int) ($item['eracs_tindakan'] ?? 0);
                $insentifEracs = $tindakanEracs * 100000;

                // 3. JAGA IGD: total jaga x 350.000
                $shiftIgd = (int) ($item['igd_shift'] ?? 0);
                $jasaIgd = $shiftIgd * 350000;

                // 4. PATOLOGI KLINIK: jumlah total x 2.000
                $tindakanPatologi = (int) ($item['patologi_tindakan'] ?? 0);
                $jasaPatologi = $tindakanPatologi * 2000;

                // 5. X-RAY: total x 8.000
                $pasienXray = (int) ($item['xray_pasien'] ?? 0);
                $jasaXray = $pasienXray * 8000;

                // 6. USG: total usg x 50.000
                $pasienUsg = (int) ($item['usg_pasien'] ?? 0);
                $jasaUsg = $pasienUsg * 50000;

                // 7. Echo: total x 75.000
                $pasienEko = (int) ($item['eko_pasien'] ?? 0);
                $jasaEko = $pasienEko * 75000;

                // 8. Operasi Mata: jumlah operator x 260.000
                $tindakanOpMata = (int) ($item['operasi_mata_tindakan'] ?? 0);
                $jasaOpMata = $tindakanOpMata * 260000;

                // Total Penunjang Medis
                $jasaPenunjang = $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko;

                // Penyesuaian Manual (+/-) & Pengurangan Jasa jika ada
                $nominalPenyesuaian = (float) ($item['nominal_penyesuaian'] ?? 0);
                $alasanPenyesuaian = $item['alasan_penyesuaian'] ?? null;
                $penguranganJasa = (float) ($item['pengurangan_jasa'] ?? $item['potongan_pengganti'] ?? 0);

                // C. Total Bruto Sebelum Kepantasan
                $totalBruto = max(
                    0,
                    $jasaRajal + $jasaRanap + $jasaOperasi + $jasaOpMata
                    + $jasaAnestesi + $insentifEracs + $jasaPenunjang
                    + $jasaIgd + $nominalPenyesuaian - $penguranganJasa
                );

                // D. Jasa Kepantasan (Spesialis min Rp 5.000.000, Gigi min Rp 3.500.000)
                $penyesuaianKepantasan = 0;
                $profesiLower = strtolower($pegawai->profesi ?? '');
                if (str_contains($profesiLower, 'spesialis') && $totalBruto < 5000000) {
                    $penyesuaianKepantasan = 5000000 - $totalBruto;
                    $totalBruto = 5000000;
                } elseif (str_contains($profesiLower, 'gigi') && $totalBruto < 3500000) {
                    $penyesuaianKepantasan = 3500000 - $totalBruto;
                    $totalBruto = 3500000;
                }

                // E. Pajak PPh 21 (5%) & Total Diterima
                $totalPajak = $totalBruto * 0.05;
                $totalDiterima = $totalBruto - $totalPajak;

                $totalPelayanan = $totalPasienExcel + $shiftIgd + $tindakanEracs
                                + $pasienXray + $pasienUsg + $tindakanPatologi
                                + $pasienEko + $tindakanOpMata;

                // F. Data Informasional Jumlah Pasien/Tindakan (TIDAK MEMPENGARUHI RUMUS NOMINAL REMUNERASI)
                $existingRec = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
                    ->where('id_periode', $idPeriode)
                    ->first();

                // Jangan menimpa / mereset pegawai yang sudah terverifikasi
                if ($existingRec && in_array($existingRec->status_perhitungan, ['terverifikasi', 'final'], true)) {
                    $hasilSimpan[] = [
                        'id_perhitungan' => $existingRec->id_perhitungan,
                        'id_pegawai' => $idPegawai,
                        'nama_dokter' => $pegawai->nama_pegawai,
                        'profesi' => $pegawai->profesi,
                        'total_bruto' => (float) $existingRec->total_bruto,
                        'total_pajak' => (float) $existingRec->total_pajak,
                        'total_diterima' => (float) $existingRec->total_diterima,
                        'status_verifikasi' => $existingRec->status_perhitungan,
                    ];
                    continue;
                }

                // Pertahankan status menunggu_verifikasi bila bukan pengajuan baru
                $statusUntukPegawai = $statusTarget;
                if (
                    $existingRec
                    && $existingRec->status_perhitungan === 'menunggu_verifikasi'
                    && $statusTarget === 'belum_diajukan'
                ) {
                    $statusUntukPegawai = 'menunggu_verifikasi';
                }

                $jmlPasienRjBpjs = array_key_exists('jumlah_pasien_rj_bpjs', $item) && $item['jumlah_pasien_rj_bpjs'] !== null
                    ? (int) $item['jumlah_pasien_rj_bpjs']
                    : ((int) ($existingRec->jumlah_pasien_rj_bpjs ?? 0) ?: (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien'));

                $jmlPasienRjUmum = array_key_exists('jumlah_pasien_rj_umum', $item) && $item['jumlah_pasien_rj_umum'] !== null
                    ? (int) $item['jumlah_pasien_rj_umum']
                    : ((int) ($existingRec->jumlah_pasien_rj_umum ?? 0) ?: (int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien'));

                $jmlPasienRiBpjs = array_key_exists('jumlah_pasien_ri_bpjs', $item) && $item['jumlah_pasien_ri_bpjs'] !== null
                    ? (int) $item['jumlah_pasien_ri_bpjs']
                    : ((int) ($existingRec->jumlah_pasien_ri_bpjs ?? 0) ?: (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien'));

                $jmlPasienRiUmum = array_key_exists('jumlah_pasien_ri_umum', $item) && $item['jumlah_pasien_ri_umum'] !== null
                    ? (int) $item['jumlah_pasien_ri_umum']
                    : ((int) ($existingRec->jumlah_pasien_ri_umum ?? 0) ?: (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien'));

                $jmlPasienRaber = array_key_exists('jumlah_pasien_raber', $item) && $item['jumlah_pasien_raber'] !== null
                    ? (int) $item['jumlah_pasien_raber']
                    : ((int) ($existingRec->jumlah_pasien_raber ?? 0) ?: (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien'));

                $jmlPasienOperasi = array_key_exists('jumlah_pasien_operasi', $item) && $item['jumlah_pasien_operasi'] !== null
                    ? (int) $item['jumlah_pasien_operasi']
                    : ((int) ($existingRec->jumlah_pasien_operasi ?? 0) ?: (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'));

                $jmlPasienAnestesi = array_key_exists('jumlah_pasien_anestesi', $item) && $item['jumlah_pasien_anestesi'] !== null
                    ? (int) $item['jumlah_pasien_anestesi']
                    : (int) ($existingRec->jumlah_pasien_anestesi ?? 0);

                $payloadSimpan = [
                    'total_pelayanan' => max(1, $totalPelayanan),
                    'total_pasien' => max(1, $totalPasienExcel),
                    'jasa_rajal' => $jasaRajal,
                    'jasa_ranap' => $jasaRanap,
                    'jasa_operasi' => $jasaOperasi + $jasaOpMata,
                    'jasa_anestesi' => $jasaAnestesi,
                    'insentif_eracs' => $insentifEracs,
                    'jasa_penunjang' => $jasaPenunjang,
                    'jasa_jaga_visite' => $jasaIgd,
                    'jasa_igd' => $jasaIgd,
                    'jasa_radiologi_xray' => $jasaXray,
                    'jasa_radiologi_usg' => $jasaUsg,
                    'jasa_patologi_klinik' => $jasaPatologi,
                    'jasa_ekokardiografi' => $jasaEko,
                    'jasa_operasi_mata' => $jasaOpMata,
                    'potongan_pengganti' => $penguranganJasa,
                    'penyesuaian_kepantasan' => $penyesuaianKepantasan,
                    'total_bruto' => $totalBruto,
                    'total_pajak' => $totalPajak,
                    'total_diterima' => $totalDiterima,
                    'jenis_perhitungan' => 'reguler',
                    'status_perhitungan' => $statusUntukPegawai,
                    'catatan_penyesuaian' => $alasanPenyesuaian,
                    'tanggal_perhitungan' => now()->toDateString(),
                ];

                if (Schema::hasColumn('perhitungan_remunerasi', 'jumlah_pasien_rj_bpjs')) {
                    $payloadSimpan['jumlah_pasien_rj_bpjs'] = $jmlPasienRjBpjs;
                    $payloadSimpan['jumlah_pasien_rj_umum'] = $jmlPasienRjUmum;
                    $payloadSimpan['jumlah_pasien_ri_bpjs'] = $jmlPasienRiBpjs;
                    $payloadSimpan['jumlah_pasien_ri_umum'] = $jmlPasienRiUmum;
                    $payloadSimpan['jumlah_pasien_raber'] = $jmlPasienRaber;
                    $payloadSimpan['jumlah_pasien_operasi'] = $jmlPasienOperasi;
                    $payloadSimpan['jumlah_pasien_anestesi'] = $jmlPasienAnestesi;
                }

                // G. Simpan ke tabel perhitungan_remunerasi
                $record = PerhitunganRemunerasi::updateOrCreate(
                    [
                        'id_pegawai' => $idPegawai,
                        'id_periode' => $idPeriode,
                    ],
                    $payloadSimpan
                );

                $hasilSimpan[] = [
                    'id_perhitungan' => $record->id_perhitungan,
                    'id_pegawai' => $idPegawai,
                    'nama_dokter' => $pegawai->nama_pegawai,
                    'profesi' => $pegawai->profesi,
                    'total_bruto' => $totalBruto,
                    'total_pajak' => $totalPajak,
                    'total_diterima' => $totalDiterima,
                    'status_verifikasi' => $record->status_perhitungan,
                ];
            }

            DB::table('import_remunerasi_logs')
                ->where('id_periode', $idPeriode)
                ->update(['status' => 'dikonfirmasi']);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Perhitungan remunerasi berhasil disimpan dengan status ' . $statusTarget . '.',
                'data' => $hasilSimpan
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan perhitungan remunerasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 4. Mulai Siklus Remunerasi Baru (Periode Baru) setelah semua pegawai pada periode aktif terverifikasi
     */
    public function mulaiRemunerasiBaru(Request $request)
    {
        $idPeriode = $request->input('id_periode') ?? $request->query('id_periode');
        $periodeAktif = PeriodeRemunerasi::resolveTargetOrCurrent($idPeriode !== null ? (string) $idPeriode : null);

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Periode remunerasi tidak ditemukan.',
            ], 404);
        }

        $tenagaMedisIds = Pegawai::whereDoesntHave('akun', function ($q) {
            $q->whereIn('role', ['super_admin', 'ketua_remunerasi']);
        })->pluck('id_pegawai');

        if ($tenagaMedisIds->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tenaga medis belum tersedia.',
            ], 422);
        }

        $terverifikasiCount = PerhitunganRemunerasi::where('id_periode', $periodeAktif->id_periode)
            ->whereIn('id_pegawai', $tenagaMedisIds)
            ->whereIn('status_perhitungan', ['terverifikasi', 'final'])
            ->count();

        if ($terverifikasiCount < $tenagaMedisIds->count()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Remunerasi baru hanya dapat dimulai setelah seluruh tenaga medis pada periode ini terverifikasi.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            if (Schema::hasColumn('periode_remunerasi', 'status')) {
                $periodeAktif->status = 'selesai';
                $periodeAktif->save();
            }

            $baseDate = $periodeAktif->tanggal_mulai
                ? \Carbon\Carbon::parse($periodeAktif->tanggal_mulai, 'Asia/Jakarta')->addMonthNoOverflow()->startOfMonth()
                : \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth();

            $namaBulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $namaPeriodeBaru = ($namaBulan[$baseDate->month] ?? $baseDate->format('F')) . ' ' . $baseDate->year;

            $existingSameNameCount = PeriodeRemunerasi::where('nama_periode', 'like', $namaPeriodeBaru . '%')->count();
            if ($existingSameNameCount > 0) {
                $namaPeriodeBaru .= ' (Siklus ' . ($existingSameNameCount + 1) . ')';
            }

            $payloadBaru = [
                'nama_periode' => substr($namaPeriodeBaru, 0, 50),
                'tanggal_mulai' => $baseDate->toDateString(),
                'tanggal_selesai' => $baseDate->copy()->endOfMonth()->toDateString(),
            ];
            if (Schema::hasColumn('periode_remunerasi', 'status')) {
                $payloadBaru['status'] = 'aktif';
            }

            $periodeBaru = PeriodeRemunerasi::create($payloadBaru);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Periode remunerasi baru (' . $periodeBaru->nama_periode . ') berhasil dimulai.',
                'data' => $periodeBaru,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memulai remunerasi baru: ' . $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // HELPER PARSING EXCEL
    // =========================================================================

    private function deteksiKategoriSheet(string $sheetName, string $fileName): ?string
    {
        $s = trim((string) preg_replace('/[\s_\-]+/', ' ', strtolower(trim($sheetName))));
        $fileBase = pathinfo($fileName, PATHINFO_FILENAME);
        $f = trim((string) preg_replace('/[\s_\-]+/', ' ', strtolower(trim($fileBase))));

        // Raber Inap & Raber ICU dijadikan satu kategori 'raber'
        if (str_contains($s, 'raber')) return 'raber';
        if (str_contains($s, 'rj umum') || str_contains($s, 'rawat jalan umum')) return 'rj_umum';
        if (str_contains($s, 'ri umum') || str_contains($s, 'rawat inap umum')) return 'ri_umum';
        if (str_contains($s, 'rawat jalan bpjs') || str_contains($s, 'rj bpjs') || $s === 'rj') return 'rj_bpjs';
        if (str_contains($s, 'rawat inap bpjs') || str_contains($s, 'ri bpjs') || $s === 'ri') return 'ri_bpjs';
        if ($s === 'ok' || str_contains($s, 'operasi')) return 'ok';

        if (str_contains($f, 'raber')) return 'raber';
        if (str_contains($f, 'rj umum') || str_contains($f, 'rawat jalan umum')) return 'rj_umum';
        if (str_contains($f, 'ri umum') || str_contains($f, 'rawat inap umum')) return 'ri_umum';
        if (str_contains($f, 'rj bpjs') || str_contains($f, 'rawat jalan')) return 'rj_bpjs';
        if (str_contains($f, 'ri bpjs') || str_contains($f, 'rawat inap')) return 'ri_bpjs';
        if ($f === 'ok' || preg_match('/\bok\b/', $f) || str_contains($f, 'operasi')) return 'ok';

        return null;
    }

    private function ambilNilaiKolom(array $row, array $header, array $kandidatNamaKolom)
    {
        foreach ($header as $colLetter => $colTitle) {
            if (in_array($colTitle, $kandidatNamaKolom)) {
                return $row[$colLetter] ?? null;
            }
        }
        return null;
    }

    private function parseBarisRaber(array $row, array $header, string $sheetName, array &$agregasiDokter): void
    {
        $isIcu = str_contains(strtolower($sheetName), 'icu');

        if ($isIcu) {
            $nilaiTotal = (float) ($row['D'] ?? 0);
            $pasanganKolom = [
                ['F', 'J'], // dpjp utama
                ['G', 'K'], // raber 1
                ['H', 'L'], // raber 2
                ['I', 'M'], // raber 3
            ];
            foreach ($pasanganKolom as [$colNama, $colJasa]) {
                $nama = $row[$colNama] ?? null;
                $jasa = (float) ($row[$colJasa] ?? 0);
                if ($nama && $jasa > 0) {
                    $this->tambahAgregasiRaber($agregasiDokter, $nama, $nilaiTotal, $jasa);
                }
            }
        } else {
            // Format Raber Rawat Inap standar atau kolom umum (nama dokter & nominal)
            $dpjp = $this->ambilNilaiKolom($row, $header, ['dpjp utama']);
            if ($dpjp) {
                $raber1 = $this->ambilNilaiKolom($row, $header, ['raber 1']);
                $raber2 = $this->ambilNilaiKolom($row, $header, ['raber 2']);
                $nilaiTotal = (float) $this->ambilNilaiKolom($row, $header, ['nilai', 'total_tarif']);
                $jasa1 = (float) $this->ambilNilaiKolom($row, $header, ['nilai 1', 'nominal']);
                $jasa2 = (float) $this->ambilNilaiKolom($row, $header, ['nilai 2']);

                if ($jasa1 > 0) {
                    $this->tambahAgregasiRaber($agregasiDokter, $dpjp, $nilaiTotal / 2, $jasa1);
                }
                $dokterPendamping = $raber1 ?: $raber2;
                if ($dokterPendamping && $jasa2 > 0) {
                    $this->tambahAgregasiRaber($agregasiDokter, $dokterPendamping, $nilaiTotal / 2, $jasa2);
                }
            } else {
                // Fallback jika file raber hanya terdiri dari kolom nama_dokter & nominal hasil akhir
                $namaDokter = $this->ambilNilaiKolom($row, $header, ['nama dokter', 'dpjp', 'nama_dokter', 'dokter']);
                $nominalAkhir = (float) $this->ambilNilaiKolom($row, $header, ['nominal', 'hasil_akhir', 'jasa', 'total_tarif', 'tarif']);
                if ($namaDokter && $nominalAkhir > 0) {
                    $this->tambahAgregasiRaber($agregasiDokter, $namaDokter, $nominalAkhir, $nominalAkhir);
                }
            }
        }
    }

    private function tambahAgregasiRaber(array &$agregasiDokter, string $namaDokter, float $tarif, float $jasa): void
    {
        $key = strtoupper(trim($namaDokter));
        if (!isset($agregasiDokter[$key])) {
            $agregasiDokter[$key] = [
                'nama_asli' => trim($namaDokter),
                'jumlah_pasien' => 0,
                'total_tarif' => 0,
                'nominal_jasa' => 0,
            ];
        }
        $agregasiDokter[$key]['jumlah_pasien'] += 1;
        $agregasiDokter[$key]['total_tarif'] += $tarif;
        $agregasiDokter[$key]['nominal_jasa'] += $jasa;
    }

    private function hitungPersentaseKategori(string $kategori, float $totalTarif, float $jasaRaberLangsung = 0): float
    {
        return match ($kategori) {
            'rj_umum', 'rj_bpjs' => $totalTarif * 0.17,
            'ri_umum', 'ri_bpjs' => $totalTarif * 0.07,
            'ok' => $totalTarif * 0.15,
            'raber' => $jasaRaberLangsung > 0 ? $jasaRaberLangsung : $totalTarif, // Langsung nominal akhir Excel
            default => 0,
        };
    }

    private function cariPegawaiByNama(string $namaExcel, $allPegawai)
    {
        $bersihExcel = $this->normalisasiNamaDokter($namaExcel);
        foreach ($allPegawai as $p) {
            $bersihDb = $this->normalisasiNamaDokter($p->nama_pegawai);
            if ($bersihExcel === $bersihDb || str_contains($bersihDb, $bersihExcel) || str_contains($bersihExcel, $bersihDb)) {
                return $p;
            }
        }
        return null;
    }

    private function normalisasiNamaDokter(string $nama): string
    {
        $nama = strtolower($nama);
        $nama = preg_replace('/\b(dr|sp\.pd|sp\.og|sp\.b|sp\.s|sp\.m|sp\.a|sp\.jp|sp\.an|sp\.ot|sp\.thtbkl|fiha|fipm|m\.biomed|m\.ked\.klin|mm\.kes|prof)\b\.?/i', '', $nama);
        $nama = preg_replace('/[^a-z]/', '', $nama);
        return trim($nama);
    }
}
