<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;

class RemunerasiImportController extends Controller
{
    /**
     * 1. Upload & Parse File Excel (Mendukung Multi-File & Multi-Sheet)
     * Sesuai format sheet PERHITUNGAN.xlsx & TEMPLATE REMUNERASI MEDIS.xlsx
     */
    public function uploadExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'files' => 'required',
            'files.*' => 'file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'files.required' => 'Minimal 1 file Excel wajib diunggah.',
            'files.*.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $idPeriode = $request->id_periode;
        $files = is_array($request->file('files')) ? $request->file('files') : [$request->file('files')];
        $allPegawai = Pegawai::all();

        DB::beginTransaction();
        try {
            $uploadedSummary = [];

            foreach ($files as $file) {
                $originalName = $file->getClientOriginalName();
                $spreadsheet = IOFactory::load($file->getPathname());
                $sheetNames = $spreadsheet->getSheetNames();
                $totalRowsImported = 0;

                // Buat log import untuk file ini
                $idImport = DB::table('import_remunerasi_logs')->insertGetId([
                    'id_periode' => $idPeriode,
                    'nama_file' => $originalName,
                    'kategori_sheet' => implode(', ', $sheetNames),
                    'jumlah_baris' => 0,
                    'status' => 'draft',
                    'uploaded_by' => $request->user()->nama ?? $request->user()->email ?? 'Super Admin',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($sheetNames as $sheetName) {
                    $kategori = $this->deteksiKategoriSheet($sheetName, $originalName);
                    if (!$kategori) {
                        continue; // Lewati sheet yang bukan kategori perhitungan (misal: pivot/rekap/igd kosong)
                    }

                    $sheet = $spreadsheet->getSheetByName($sheetName);
                    $rows = $sheet->toArray(null, true, true, true);
                    if (count($rows) < 2) {
                        continue;
                    }

                    // Deteksi header baris pertama
                    $header = array_map(fn($h) => strtolower(trim((string) $h)), $rows[1]);
                    $agregasiDokter = [];

                    for ($i = 2; $i <= count($rows); $i++) {
                        $row = $rows[$i];
                        if (empty(array_filter($row))) {
                            continue;
                        }

                        // Parsing khusus sheet Raber & Raber ICU
                        if (in_array($kategori, ['raber', 'raber_icu'])) {
                            $this->parseBarisRaber($row, $header, $kategori, $agregasiDokter);
                            $totalRowsImported++;
                            continue;
                        }

                        // Parsing standar (RJ Umum, RI Umum, RJ BPJS, RI BPJS, OK)
                        $namaDokter = $this->ambilNilaiKolom($row, $header, ['nama dokter', 'dpjp', 'nama_dokter', 'dokter']);
                        $tarif = (float) $this->ambilNilaiKolom($row, $header, ['total_tarif', 'total tarif', 'biaya', 'total_tarif ok', 'tarif']);

                        if (!$namaDokter || $tarif <= 0) {
                            continue;
                        }

                        $key = strtoupper(trim($namaDokter));
                        if (!isset($agregasiDokter[$key])) {
                            $agregasiDokter[$key] = [
                                'nama_asli' => trim($namaDokter),
                                'jumlah_pasien' => 0,
                                'total_tarif' => 0,
                            ];
                        }

                        $agregasiDokter[$key]['jumlah_pasien'] += 1;
                        $agregasiDokter[$key]['total_tarif'] += $tarif;
                        $totalRowsImported++;
                    }

                    // Simpan hasil agregasi per dokter ke import_remunerasi_details
                    foreach ($agregasiDokter as $item) {
                        $pegawaiCocok = $this->cariPegawaiByNama($item['nama_asli'], $allPegawai);
                        $nominalJasa = $this->hitungPersentaseKategori($kategori, $item['total_tarif'], $item['nominal_jasa'] ?? null);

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
                'data' => $uploadedSummary
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memproses file Excel: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 2. Preview Data Import (Untuk Halaman Gambar 1 & Kolom Read-Only Gambar 2)
     */
    public function previewImport(Request $request)
    {
        $idPeriode = $request->query('id_periode');
        $periodeAktif = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        if (!$periodeAktif) {
            return response()->json(['status' => 'error', 'message' => 'Periode tidak ditemukan.'], 404);
        }

        // Ambil daftar file sumber yang sudah diupload pada periode ini
        $sumberFiles = DB::table('import_remunerasi_logs')
            ->where('id_periode', $periodeAktif->id_periode)
            ->orderBy('created_at', 'desc')
            ->get();

        // Ambil rincian data hasil pembacaan Excel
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
                        'raber_icu' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'raber' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                        'ok' => ['pasien' => 0, 'total_tarif' => 0, 'nominal_jasa' => 0],
                    ]
                ];
            }

            $kat = $d->kategori;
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
     * 3. Simpan Input Manual (Gambar 2) + Kalkulasi Final ke Tabel Perhitungan Remunerasi (Gambar 3)
     * Setelah endpoint ini dipanggil, data langsung tersimpan di DB dan muncul di role Ketua Remunerasi!
     */
    public function simpanPerhitunganLengkap(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'items' => 'required|array|min:1',
            'items.*.id_pegawai' => 'required|exists:pegawai,id_pegawai',
            'ajukan_langsung' => 'nullable|boolean', // true jika langsung dikirim ke Ketua Remunerasi
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $idPeriode = $request->id_periode;
        $statusTarget = $request->boolean('ajukan_langsung') ? 'menunggu_verifikasi' : 'belum_diajukan';

        DB::beginTransaction();
        try {
            $hasilSimpan = [];

            foreach ($request->items as $item) {
                $idPegawai = $item['id_pegawai'];
                $pegawai = Pegawai::find($idPegawai);

                // A. Ambil akumulasi jasa dari Excel (import_remunerasi_details)
                $excelDetails = DB::table('import_remunerasi_details')
                    ->where('id_periode', $idPeriode)
                    ->where('id_pegawai', $idPegawai)
                    ->get();

                $totalPasienExcel = (int) $excelDetails->sum('jumlah_pasien');
                $jasaRajal = (float) $excelDetails->whereIn('kategori', ['rj_umum', 'rj_bpjs'])->sum('nominal_jasa');
                $jasaRanap = (float) $excelDetails->whereIn('kategori', ['ri_umum', 'ri_bpjs', 'raber', 'raber_icu'])->sum('nominal_jasa');
                $jasaOperasi = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');

                // B. Hitung komponen Input Manual (sesuai Gambar 2)
                // 1. IGD: Rp350.000/shift (ada internsip) atau Rp250.000/shift (tidak ada internsip)
                $shiftIgd = (int) ($item['igd_shift'] ?? 0);
                $adaInternsip = (bool) ($item['igd_ada_internsip'] ?? true);
                $tarifIgd = $adaInternsip ? 350000 : 250000;
                $jasaIgd = $shiftIgd * $tarifIgd;

                // 2. Anestesi: 40% dari nilai operator (atau input manual tindakan anestesi)
                $jasaAnestesi = (float) ($item['nominal_anestesi'] ?? 0);
                if (isset($item['nilai_operator']) && $item['nilai_operator'] > 0) {
                    $jasaAnestesi = (float) $item['nilai_operator'] * 0.40;
                }

                // 3. ERACS: Rp100.000 per tindakan
                $tindakanEracs = (int) ($item['eracs_tindakan'] ?? 0);
                $insentifEracs = $tindakanEracs * 100000;

                // 4. Radiologi X-Ray: Rp8.000 per pasien
                $pasienXray = (int) ($item['xray_pasien'] ?? 0);
                $jasaXray = $pasienXray * 8000;

                // 5. Radiologi USG: Rp50.000 per pasien
                $pasienUsg = (int) ($item['usg_pasien'] ?? 0);
                $jasaUsg = $pasienUsg * 50000;

                // 6. Patologi Klinik: Rp2.000 per tindakan
                $tindakanPatologi = (int) ($item['patologi_tindakan'] ?? 0);
                $jasaPatologi = $tindakanPatologi * 2000;

                // 7. Ekokardiografi: Rp75.000 per pasien
                $pasienEko = (int) ($item['eko_pasien'] ?? 0);
                $jasaEko = $pasienEko * 75000;

                // 8. Operasi Mata (Anestesi Mandiri): Rp260.000 per tindakan
                $tindakanOpMata = (int) ($item['operasi_mata_tindakan'] ?? 0);
                $jasaOpMata = $tindakanOpMata * 260000;

                // Total Penunjang Medis (Lab + Rad + Eko)
                $jasaPenunjang = $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko;

                // 9. Penyesuaian Manual (+/-)
                $nominalPenyesuaian = (float) ($item['nominal_penyesuaian'] ?? 0);
                $alasanPenyesuaian = $item['alasan_penyesuaian'] ?? null;

                // C. Total Bruto Sebelum Kepantasan
                $totalBruto = $jasaRajal + $jasaRanap + $jasaOperasi + $jasaOpMata
                            + $jasaAnestesi + $insentifEracs + $jasaPenunjang
                            + $jasaIgd + $nominalPenyesuaian;

                // D. Jasa Kepantasan (Minimum Spesialis Rp5.000.000, Gigi Rp3.500.000)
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

                // F. Simpan ke tabel utama perhitungan_remunerasi agar tampil di Ketua Remunerasi!
                $record = PerhitunganRemunerasi::updateOrCreate(
                    [
                        'id_pegawai' => $idPegawai,
                        'id_periode' => $idPeriode,
                    ],
                    [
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
                        'penyesuaian_kepantasan' => $penyesuaianKepantasan,
                        'total_bruto' => $totalBruto,
                        'total_pajak' => $totalPajak,
                        'total_diterima' => $totalDiterima,
                        'jenis_perhitungan' => 'reguler',
                        'status_perhitungan' => $statusTarget,
                        'catatan_penyesuaian' => $alasanPenyesuaian,
                        'tanggal_perhitungan' => now()->toDateString(),
                    ]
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

            // Tandai file import sebagai dikonfirmasi
            DB::table('import_remunerasi_logs')
                ->where('id_periode', $idPeriode)
                ->update(['status' => 'dikonfirmasi']);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Perhitungan remunerasi berhasil disimpan dan siap diverifikasi.',
                'data' => $hasilSimpan
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan perhitungan remunerasi: ' . $e->getMessage()
            ], 500);
        }
    }

    // =========================================================================
    // HELPER PARSING EXCEL & MATCHING NAMA DOKTER
    // =========================================================================

    private function deteksiKategoriSheet(string $sheetName, string $fileName): ?string
    {
        $s = strtolower(trim($sheetName));
        $f = strtolower(trim($fileName));

        if (str_contains($s, 'raber icu') || str_contains($s, 'raber_icu')) return 'raber_icu';
        if (str_contains($s, 'raber')) return 'raber';
        if (str_contains($s, 'rj umum') || str_contains($s, 'rawat jalan umum')) return 'rj_umum';
        if (str_contains($s, 'ri umum') || str_contains($s, 'rawat inap umum')) return 'ri_umum';
        if (str_contains($s, 'rawat jalan bpjs') || str_contains($s, 'rj bpjs') || $s === 'rj') return 'rj_bpjs';
        if (str_contains($s, 'rawat inap bpjs') || str_contains($s, 'ri bpjs') || $s === 'ri') return 'ri_bpjs';
        if ($s === 'ok' || str_contains($s, 'operasi')) return 'ok';

        // Fallback jika sheet bernama "Sheet1" maka deteksi dari nama file
        if (str_contains($f, 'raber icu')) return 'raber_icu';
        if (str_contains($f, 'raber')) return 'raber';
        if (str_contains($f, 'rj umum')) return 'rj_umum';
        if (str_contains($f, 'ri umum')) return 'ri_umum';
        if (str_contains($f, 'rj bpjs') || str_contains($f, 'rawat jalan')) return 'rj_bpjs';
        if (str_contains($f, 'ri bpjs') || str_contains($f, 'rawat inap')) return 'ri_bpjs';
        if (str_contains($f, 'ok') || str_contains($f, 'operasi')) return 'ok';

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

    private function parseBarisRaber(array $row, array $header, string $kategori, array &$agregasiDokter): void
    {
        if ($kategori === 'raber') {
            $dpjp = $this->ambilNilaiKolom($row, $header, ['dpjp utama']);
            $raber1 = $this->ambilNilaiKolom($row, $header, ['raber 1']);
            $raber2 = $this->ambilNilaiKolom($row, $header, ['raber 2']);
            $nilaiTotal = (float) $this->ambilNilaiKolom($row, $header, ['nilai']);
            $jasa1 = (float) $this->ambilNilaiKolom($row, $header, ['nilai 1']);
            $jasa2 = (float) $this->ambilNilaiKolom($row, $header, ['nilai 2']);

            if ($dpjp && $jasa1 > 0) {
                $this->tambahAgregasiRaber($agregasiDokter, $dpjp, $nilaiTotal / 2, $jasa1);
            }
            $dokterPendamping = $raber1 ?: $raber2;
            if ($dokterPendamping && $jasa2 > 0) {
                $this->tambahAgregasiRaber($agregasiDokter, $dokterPendamping, $nilaiTotal / 2, $jasa2);
            }
        } elseif ($kategori === 'raber_icu') {
            // Pada sheet raber icu terdapat pasangan kolom nama dokter (F,G,H,I) dan nominal jasanya (J,K,L,M)
            $nilaiTotal = (float) ($row['D'] ?? 0);
            $pasanganKolom = [
                ['F', 'J'], // dpjp utama
                ['G', 'K'], // raber 1
                ['H', 'L'], // raber 2
                ['I', 'M'], // raber 3 (dokter operasi)
            ];
            foreach ($pasanganKolom as [$colNama, $colJasa]) {
                $nama = $row[$colNama] ?? null;
                $jasa = (float) ($row[$colJasa] ?? 0);
                if ($nama && $jasa > 0) {
                    $this->tambahAgregasiRaber($agregasiDokter, $nama, $nilaiTotal, $jasa);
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
        $agregasiDokter[$key]['nominal_jasa'] = ($agregasiDokter[$key]['nominal_jasa'] ?? 0) + $jasa;
    }

    private function hitungPersentaseKategori(string $kategori, float $totalTarif, ?float $jasaSudahDihitung): float
    {
        if ($jasaSudahDihitung !== null && $jasaSudahDihitung > 0) {
            return $jasaSudahDihitung;
        }
        return match ($kategori) {
            'rj_umum', 'rj_bpjs' => $totalTarif * 0.17,
            'ri_umum', 'ri_bpjs' => $totalTarif * 0.07,
            'ok' => $totalTarif * 0.15,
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
        // Hapus gelar umum agar pencocokan nama inti dokter lebih akurat
        $nama = preg_replace('/\b(dr|sp\.pd|sp\.og|sp\.b|sp\.s|sp\.m|sp\.a|sp\.jp|sp\.an|sp\.ot|sp\.thtbkl|fiha|fipm|m\.biomed|m\.ked\.klin|mm\.kes|prof)\b\.?/i', '', $nama);
        $nama = preg_replace('/[^a-z]/', '', $nama);
        return trim($nama);
    }
}
