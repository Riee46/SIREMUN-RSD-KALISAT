<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\Pelayanan;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class RemunerasiController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/remunerasi",
     *     tags={"Remunerasi"},
     *     summary="Menampilkan daftar tenaga medis beserta ringkasan hasil perhitungan remunerasi",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_periode", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status_verifikasi", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Berhasil memuat data"),
     *     @OA\Response(response=404, description="Periode tidak ditemukan")
     * )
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

        $query = Pegawai::with(['perhitunganRemunerasi' => function ($q) use ($periodeAktif) {
            $q->where('id_periode', $periodeAktif->id_periode);
        }])->whereDoesntHave('akun', function ($q) {
            $q->whereIn('role', ['super_admin', 'ketua_remunerasi']);
        });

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
     * @OA\Get(
     *     path="/api/remunerasi/status-verifikasi",
     *     tags={"Remunerasi"},
     *     summary="Melihat Status Verifikasi Remunerasi",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_periode", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil memuat data status"),
     *     @OA\Response(response=404, description="Periode tidak ditemukan")
     * )
     */
    public function statusVerifikasi(Request $request)
    {
        $idPeriode = $request->query('id_periode');
        if ($idPeriode) {
            $periodeAktif = PeriodeRemunerasi::find($idPeriode);
        } elseif (Schema::hasColumn('periode_remunerasi', 'status')) {
            $periodeAktif = PeriodeRemunerasi::where('status', 'aktif')
                ->orderByDesc('id_periode')
                ->first() ?? PeriodeRemunerasi::latest('id_periode')->first();
        } else {
            $periodeAktif = PeriodeRemunerasi::latest('id_periode')->first();
        }

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia.'
            ], 404);
        }

        $role = $request->user()->role ?? 'super_admin';

        // Hanya ambil pegawai yang SUDAH memiliki baris data di perhitungan_remunerasi pada periode ini
        $dokterList = Pegawai::with(['perhitunganRemunerasi' => function ($q) use ($periodeAktif) {
            $q->where('id_periode', $periodeAktif->id_periode);
        }])
        ->whereHas('perhitunganRemunerasi', function ($q) use ($periodeAktif) {
            $q->where('id_periode', $periodeAktif->id_periode);
        })
        ->whereDoesntHave('akun', function ($q) {
            $q->whereIn('role', ['super_admin', 'ketua_remunerasi']);
        })
        ->orderBy('nama_pegawai', 'asc')
        ->get();

        $daftarStatus = collect();

        foreach ($dokterList as $pegawai) {
            $remun = $pegawai->perhitunganRemunerasi->first();
            if (!$remun) {
                continue;
            }

            $rawStatus = $remun->status_perhitungan ?: 'belum_diajukan';
            if (in_array($rawStatus, ['perubahan_pengajuan', 'draft'], true)) {
                $status = 'belum_diajukan';
            } elseif ($rawStatus === 'final') {
                $status = 'terverifikasi';
            } else {
                $status = $rawStatus;
            }

            if ($role === 'ketua_remunerasi' && !in_array($status, ['menunggu_verifikasi', 'terverifikasi'], true)) {
                continue;
            }

            $daftarStatus->push([
                'id_perhitungan' => $remun->id_perhitungan,
                'id_pegawai' => $pegawai->id_pegawai,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'nik' => $pegawai->nik,
                'nip' => $pegawai->nip,
                'profesi' => $pegawai->profesi,
                'unit_kerja' => $pegawai->unit_kerja,
                'total_diterima' => (float) $remun->total_diterima,
                'total_diterima_format' => 'Rp ' . number_format((float) $remun->total_diterima, 0, ',', '.'),
                'status_verifikasi' => $status,
                'catatan_penyesuaian' => $remun->catatan_penyesuaian,
                'tanggal_perhitungan' => $remun->tanggal_perhitungan,
            ]);
        }

        $jumlahRiwayatPerubahan = $daftarStatus->isNotEmpty() && Schema::hasTable('riwayat_perubahan_remunerasi')
            ? DB::table('riwayat_perubahan_remunerasi')
                ->whereIn('id_perhitungan', $daftarStatus->pluck('id_perhitungan')->filter()->all())
                ->distinct('id_pegawai')
                ->count('id_pegawai')
            : 0;

        if ($role === 'ketua_remunerasi') {
            $ringkasan = [
                'total_pegawai' => $daftarStatus->count(),
                'belum_diajukan' => 0,
                'menunggu_verifikasi' => $daftarStatus->where('status_verifikasi', 'menunggu_verifikasi')->count(),
                'perubahan_pengajuan' => $jumlahRiwayatPerubahan,
                'terverifikasi' => $daftarStatus->where('status_verifikasi', 'terverifikasi')->count(),
            ];
        } else {
            $ringkasan = [
                'total_pegawai' => $daftarStatus->count(),
                'belum_diajukan' => $daftarStatus->where('status_verifikasi', 'belum_diajukan')->count(),
                'menunggu_verifikasi' => $daftarStatus->where('status_verifikasi', 'menunggu_verifikasi')->count(),
                'perubahan_pengajuan' => $jumlahRiwayatPerubahan,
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
     * @OA\Get(
     *     path="/api/remunerasi/riwayat-saya",
     *     tags={"Remunerasi"},
     *     summary="Melihat riwayat remunerasi milik user yang sedang login",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Berhasil memuat riwayat")
     * )
     */
    public function riwayatSaya(Request $request)
    {
        return $this->riwayatPeriodeUnified($request);
    }

    public function riwayatSayaKhususUser(Request $request)
    {
        return $this->riwayatPeriodeUnified($request);
    }

    public function riwayatPeriodeUnified(Request $request)
    {
        $akun = $request->user();
        $role = $akun->role ?? 'user';
        
        $idPegawai = $request->query('id_pegawai');

        if (!$idPegawai && $request->filled('nik')) {
            $idPegawai = Pegawai::where('nik', $request->query('nik'))->value('id_pegawai');
        }

        if (!$idPegawai) {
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
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Parameter id_pegawai wajib disertakan untuk melihat riwayat pegawai.'
                ], 422);
            }
        }

        $pegawai = Pegawai::find($idPegawai);
        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tenaga medis tidak ditemukan.'
            ], 404);
        }

        $verifiedList = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $idPegawai)
            ->whereIn('status_perhitungan', ['terverifikasi', 'final'])
            ->orderBy('id_periode', 'desc')
            ->get();

        $groupedByYear = $verifiedList->groupBy(function ($item) {
            if ($item->periode && !empty($item->periode->tanggal_mulai)) {
                return date('Y', strtotime($item->periode->tanggal_mulai));
            }
            if ($item->periode && preg_match('/(20\d{2})/', $item->periode->nama_periode, $matches)) {
                return $matches[1];
            }
            return date('Y', strtotime($item->tanggal_perhitungan ?? now()));
        });

        $daftarTahun = $groupedByYear->map(function ($items, $tahun) {
            return [
                'tahun' => (string) $tahun,
                'jumlah_periode' => $items->count(),
                'daftar_periode' => $items->map(function ($remun) {
                    return [
                        'id_perhitungan' => $remun->id_perhitungan,
                        'id_periode' => $remun->id_periode,
                        'nama_periode' => $remun->periode->nama_periode ?? ('Periode #' . $remun->id_periode),
                        'status_label' => 'Remunerasi diterima',
                        'total_diterima' => (float) $remun->total_diterima,
                        'total_diterima_format' => 'Rp ' . number_format($remun->total_diterima, 0, ',', '.'),
                        'tanggal_verifikasi' => $remun->updated_at ? $remun->updated_at->toDateString() : $remun->tanggal_perhitungan,
                    ];
                })->values()
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar riwayat periode terverifikasi berhasil dimuat.',
            'data' => [
                'pegawai' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_dokter' => $pegawai->nama_pegawai,
                    'nik' => $pegawai->nik,
                    'profesi' => $pegawai->profesi,
                ],
                'total_periode' => $verifiedList->count(),
                'daftar_tahun' => $daftarTahun
            ]
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/remunerasi/riwayat-periode",
     *     tags={"Remunerasi"},
     *     summary="Melihat rekapitulasi riwayat remunerasi setiap periode",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Berhasil memuat rekapitulasi")
     * )
     */
    public function riwayatSetiapPeriode(Request $request)
    {
        return $this->riwayatPeriodeUnified($request);
    }

    /**
     * @OA\Get(
     *     path="/api/remunerasi/riwayat-saya/detail/{id_periode}",
     *     tags={"Remunerasi"},
     *     summary="Melihat detail riwayat remunerasi per periode (Khusus User)",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_periode", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="id_pegawai", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Berhasil memuat detail")
     * )
     */
    public function detailRiwayatSayaKhususUser(Request $request, $id_periode)
    {
        return $this->detailRiwayatPeriode($request, $id_periode);
    }

    /**
     * @OA\Get(
     *     path="/api/remunerasi/riwayat-periode/detail/{id_periode}",
     *     tags={"Remunerasi"},
     *     summary="Melihat detail riwayat remunerasi periode tertentu",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_periode", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="id_pegawai", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Berhasil memuat detail")
     * )
     */
    public function detailRiwayatPeriode(Request $request, $id_periode)
    {
        $akun = $request->user();
        $role = $akun->role ?? 'user';

        $idPegawai = $request->query('id_pegawai');

        if (!$idPegawai && $request->filled('nik')) {
            $idPegawai = Pegawai::where('nik', $request->query('nik'))->value('id_pegawai');
        }

        if (!$idPegawai) {
            if ($role === 'user') {
                $idPegawai = $akun->id_pegawai;
                if (empty($idPegawai) && !empty($akun->nik)) {
                    $pegawaiByNik = Pegawai::where('nik', trim((string) $akun->nik))->first();
                    if ($pegawaiByNik) {
                        $idPegawai = $pegawaiByNik->id_pegawai;
                        $akun->id_pegawai = $idPegawai;
                        $akun->save();
                    }
                }
                if (empty($idPegawai) && !empty($akun->nip)) {
                    $pegawaiByNip = Pegawai::where('nip', trim((string) $akun->nip))->first();
                    if ($pegawaiByNip) {
                        $idPegawai = $pegawaiByNip->id_pegawai;
                        $akun->id_pegawai = $idPegawai;
                        $akun->save();
                    }
                }
                if (empty($idPegawai) && !empty($akun->nama)) {
                    $pegawaiByNama = Pegawai::where('nama_pegawai', trim((string) $akun->nama))->first();
                    if ($pegawaiByNama) {
                        $idPegawai = $pegawaiByNama->id_pegawai;
                        $akun->id_pegawai = $idPegawai;
                        $akun->save();
                    }
                }
            }
        }

        $pegawai = $idPegawai ? Pegawai::find($idPegawai) : null;
        if (!$pegawai && $role !== 'user') {
            return response()->json([
                'status' => 'error',
                'message' => !$idPegawai
                    ? 'Parameter id_pegawai wajib disertakan.'
                    : 'Data tenaga medis tidak ditemukan.'
            ], !$idPegawai ? 422 : 404);
        }

        $targetIdPegawai = $pegawai?->id_pegawai ?? $idPegawai;

        // Utamakan data terverifikasi/final, namun tetap kembalikan data perhitungan jika berstatus menunggu_verifikasi / belum_diajukan / draft
        $remun = $targetIdPegawai
            ? PerhitunganRemunerasi::with('periode')
                ->where('id_pegawai', $targetIdPegawai)
                ->where(function ($q) use ($id_periode) {
                    $q->where('id_periode', $id_periode)
                      ->orWhere('id_perhitungan', $id_periode);
                })
                ->orderByRaw("CASE WHEN status_perhitungan IN ('terverifikasi', 'final') THEN 0 ELSE 1 END")
                ->first()
            : null;

        $periodeModel = $remun?->periode ?? PeriodeRemunerasi::find($id_periode);
        if (!$remun && !$periodeModel) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode atau perhitungan remunerasi tidak ditemukan.'
            ], 404);
        }

        $resolvedIdPeriode = $remun?->id_periode ?? $periodeModel->id_periode;

        $excelDetails = $targetIdPegawai
            ? DB::table('import_remunerasi_details')
                ->where('id_periode', $resolvedIdPeriode)
                ->where('id_pegawai', $targetIdPegawai)
                ->get()
            : collect();

        $hasExcel = $excelDetails->isNotEmpty();
        $riBpjs = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $rjBpjs = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $raberIcu = (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa');
        $raberRaw = (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa');
        $raber = $raberRaw + $raberIcu;
        $rjUmum = $hasExcel
            ? (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa')
            : max(0.0, (float) ($remun->jasa_rajal ?? 0) - $rjBpjs);
        $riUmum = $hasExcel
            ? (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa')
            : max(0.0, (float) ($remun->jasa_ranap ?? 0) - $riBpjs - $raber);
        $okExcel = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');
        $okTarif = (float) $excelDetails->where('kategori', 'ok')->sum('total_tarif');
        $jasaOpMata = (float) ($remun->jasa_operasi_mata ?? 0);
        $operasiOk = ($hasExcel && $okExcel > 0)
            ? $okExcel
            : (float) max(0, ($remun->jasa_operasi ?? 0) - $jasaOpMata);
        $jasaIgd = (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0);
        $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
        $insentifEracs = (float) ($remun->insentif_eracs ?? 0);
        $jasaXray = (float) ($remun->jasa_radiologi_xray ?? 0);
        $jasaUsg = (float) ($remun->jasa_radiologi_usg ?? 0);
        $jasaPatologi = (float) ($remun->jasa_patologi_klinik ?? 0);
        $jasaEko = (float) ($remun->jasa_ekokardiografi ?? 0);
        $potonganPengganti = (float) ($remun->potongan_pengganti ?? 0);
        $jasaKepantasan = (float) ($remun->penyesuaian_kepantasan ?? 0);
        $totalBrutoDb = (float) ($remun?->total_bruto ?? 0);
        $totalPajakDb = (float) ($remun?->total_pajak ?? 0);
        $totalDiterimaDb = (float) ($remun?->total_diterima ?? 0);

        $sumKomp = $rjUmum + $riUmum + $riBpjs + $rjBpjs + $raber + $operasiOk + $jasaOpMata
            + $jasaIgd + $jasaAnestesi + $insentifEracs + $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko + $jasaKepantasan;
        $effectiveBrutoFallback = $totalBrutoDb > 0 ? $totalBrutoDb : ($totalDiterimaDb + $totalPajakDb);
        if ($remun && $sumKomp <= 0 && $effectiveBrutoFallback > 0) {
            $rjUmum = $effectiveBrutoFallback;
        }

        $jumlahPasienKategori = [
            'rj_bpjs' => ((int) ($remun->jumlah_pasien_rj_bpjs ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_rj_bpjs
                : (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien'),
            'rj_umum' => ((int) ($remun->jumlah_pasien_rj_umum ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_rj_umum
                : (((int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien'))
                    ?: (($sumKomp <= 0 && $effectiveBrutoFallback > 0) ? max(1, (int) ($remun->total_pelayanan ?: $remun->total_pasien ?: 1)) : 0)),
            'ri_bpjs' => ((int) ($remun->jumlah_pasien_ri_bpjs ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_ri_bpjs
                : (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien'),
            'ri_umum' => ((int) ($remun->jumlah_pasien_ri_umum ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_ri_umum
                : (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien'),
            'raber' => ((int) ($remun->jumlah_pasien_raber ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_raber
                : (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien'),
            'operasi' => ((int) ($remun->jumlah_pasien_operasi ?? 0)) > 0
                ? (int) $remun->jumlah_pasien_operasi
                : (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'),
            'anestesi' => (int) ($remun->jumlah_pasien_anestesi ?? 0),
        ];

        $inputManual = [
            'shiftIgd' => $jasaIgd > 0 ? max(1, (int) round($jasaIgd / 350000)) : 0,
            'anestesi' => $jasaAnestesi > 0 ? (float) round($jasaAnestesi / 0.06) : 0,
            'eracs' => $insentifEracs > 0 ? max(1, (int) round($insentifEracs / 100000)) : 0,
            'xray' => $jasaXray > 0 ? max(1, (int) round($jasaXray / 8000)) : 0,
            'usg' => $jasaUsg > 0 ? max(1, (int) round($jasaUsg / 50000)) : 0,
            'patologi' => $jasaPatologi > 0 ? max(1, (int) round($jasaPatologi / 2000)) : 0,
            'ekokardiografi' => $jasaEko > 0 ? max(1, (int) round($jasaEko / 75000)) : 0,
            'operasiMata' => $jasaOpMata > 0 ? max(1, (int) round($jasaOpMata / 260000)) : 0,
            'operasi' => $okTarif > 0 ? $okTarif : ($operasiOk > 0 ? (float) round($operasiOk / 0.15) : 0),
            'pengurangan_jasa_pelayanan' => $potonganPengganti,
        ];

        $namaPeriode = $periodeModel?->nama_periode ?? ('Periode #' . $resolvedIdPeriode);
        $namaPegawaiTampil = $pegawai?->nama_pegawai ?? $akun?->nama ?? 'Tenaga Medis';
        $nikTampil = $pegawai?->nik ?? $akun?->nik ?? '-';
        $nipTampil = $pegawai?->nip ?? $akun?->nip ?? '-';
        $profesiTampil = $pegawai?->profesi ?? $akun?->profesi ?? 'Tenaga Medis';
        $idPegawaiTampil = $pegawai?->id_pegawai ?? $akun?->id_pegawai ?? '-';
        $totalDiterimaVal = (float) ($remun?->total_diterima ?? 0);
        $statusPerhitungan = $remun?->status_perhitungan ?? ($hasExcel ? 'draft' : 'belum_ada');

        return response()->json([
            'status' => 'success',
            'sudah_terverifikasi' => in_array($statusPerhitungan, ['terverifikasi', 'final'], true),
            'status_perhitungan' => $statusPerhitungan,
            'message' => 'Rincian riwayat remunerasi berhasil dimuat.',
            'data' => [
                'status_perhitungan' => $statusPerhitungan,
                'sudah_terverifikasi' => in_array($statusPerhitungan, ['terverifikasi', 'final'], true),
                'pegawai' => [
                    'id_pegawai' => $idPegawaiTampil,
                    'nama' => $namaPegawaiTampil,
                    'nama_pegawai' => $namaPegawaiTampil,
                    'nama_dokter' => $namaPegawaiTampil,
                    'nik' => $nikTampil,
                    'nip' => $nipTampil,
                    'profesi' => $profesiTampil,
                ],
                'header' => [
                    'id_periode' => (int) $resolvedIdPeriode,
                    'id_perhitungan' => (int) ($remun?->id_perhitungan ?? 0),
                    'periode' => $namaPeriode,
                    'tenaga_medis' => $namaPegawaiTampil,
                    'profesi' => $profesiTampil,
                    'total_diterima' => $totalDiterimaVal,
                    'total_diterima_format' => 'Rp ' . number_format($totalDiterimaVal, 0, ',', '.'),
                ],
                'identitas_dokter' => [
                    'id_pegawai' => $idPegawaiTampil,
                    'nama' => $namaPegawaiTampil,
                    'nama_pegawai' => $namaPegawaiTampil,
                    'nama_dokter' => $namaPegawaiTampil,
                    'nik' => $nikTampil,
                    'nip' => $nipTampil,
                    'profesi' => $profesiTampil,
                ],
                'jumlah_pasien_kategori' => $jumlahPasienKategori,
                'data_excel' => [
                    'rj_umum' => $rjUmum,
                    'ri_umum' => $riUmum,
                    'ri_bpjs' => $riBpjs,
                    'rj_bpjs' => $rjBpjs,
                    'raber_icu' => $raberIcu,
                    'raber' => $raber,
                    'operasi_ok' => $operasiOk,
                    'pasien' => $jumlahPasienKategori,
                ],
                'tambahan_manual' => [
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
                    'jasa_kepantasan' => (float) ($remun?->penyesuaian_kepantasan ?? 0),
                    'input' => $inputManual,
                    'penyesuaian_remunerasi' => [
                        'nominal' => 0,
                        'alasan' => $remun?->catatan_penyesuaian,
                    ],
                ],
                'input_manual' => $inputManual,
                'pengurangan' => [
                    'pengurangan_jasa_pelayanan' => $potonganPengganti,
                    'pajak_pph21' => (float) ($remun?->total_pajak ?? 0),
                ],
                'hasil_akhir' => [
                    'total_bruto' => (float) ($remun?->total_bruto ?? 0),
                    'total_pajak' => (float) ($remun?->total_pajak ?? 0),
                    'total_diterima' => $totalDiterimaVal,
                    'total_diterima_format' => 'Rp ' . number_format($totalDiterimaVal, 0, ',', '.'),
                ]
            ]
        ], 200);
    }

    /**
     * @OA\Get(
     *     path="/api/remunerasi/riwayat-perubahan/{id_pegawai?}",
     *     tags={"Remunerasi"},
     *     summary="Melihat riwayat perubahan remunerasi",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="path", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id_periode", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil memuat riwayat perubahan")
     * )
     */
    public function riwayatPerubahan(Request $request, $id_pegawai = null)
    {
        $idPeriode = $request->query('id_periode');
        $hasTotalSebelumCol = Schema::hasColumn('riwayat_perubahan_remunerasi', 'total_sebelum_perubahan');

        $selectCols = [
            'riwayat_perubahan_remunerasi.id_riwayat',
            'riwayat_perubahan_remunerasi.id_perhitungan',
            'riwayat_perubahan_remunerasi.id_pegawai',
            'pegawai.nama_pegawai',
            'pegawai.nip',
            'pegawai.profesi',
            'pegawai.unit_kerja',
            'perhitungan_remunerasi.id_periode',
            'perhitungan_remunerasi.total_bruto as calc_total_bruto',
            'perhitungan_remunerasi.total_pajak as calc_total_pajak',
            'riwayat_perubahan_remunerasi.nilai_sebelum',
            'riwayat_perubahan_remunerasi.nilai_sesudah',
            'riwayat_perubahan_remunerasi.alasan_perubahan',
            'riwayat_perubahan_remunerasi.diubah_oleh',
            'riwayat_perubahan_remunerasi.waktu_perubahan',
        ];
        if ($hasTotalSebelumCol) {
            $selectCols[] = 'riwayat_perubahan_remunerasi.total_sebelum_perubahan';
        }

        $query = DB::table('riwayat_perubahan_remunerasi')
            ->join('pegawai', 'riwayat_perubahan_remunerasi.id_pegawai', '=', 'pegawai.id_pegawai')
            ->join('perhitungan_remunerasi', 'riwayat_perubahan_remunerasi.id_perhitungan', '=', 'perhitungan_remunerasi.id_perhitungan')
            ->select($selectCols)
            ->orderBy('riwayat_perubahan_remunerasi.waktu_perubahan', 'desc')
            ->orderBy('riwayat_perubahan_remunerasi.id_riwayat', 'desc');

        if ($id_pegawai) {
            $query->where('riwayat_perubahan_remunerasi.id_pegawai', $id_pegawai);
        }

        if ($idPeriode) {
            $query->where('perhitungan_remunerasi.id_periode', $idPeriode);
        }

        $riwayat = $query->get()->map(function ($item) use ($hasTotalSebelumCol) {
            $nilaiSebelum = ($hasTotalSebelumCol && $item->total_sebelum_perubahan !== null && (float) $item->total_sebelum_perubahan > 0)
                ? (float) $item->total_sebelum_perubahan
                : (float) ($item->nilai_sebelum ?? 0);

            // Fallback untuk data log lama yang sempat tercatat 0 padahal total_bruto perhitungan > 0
            if ($nilaiSebelum <= 0 && (float) ($item->calc_total_bruto ?? 0) > 0) {
                $estimasiNettoAwal = max(0.0, (float) $item->calc_total_bruto - (float) ($item->calc_total_pajak ?? 0));
                if ($estimasiNettoAwal > 0 && abs($estimasiNettoAwal - (float) $item->nilai_sesudah) > 0.01) {
                    $nilaiSebelum = $estimasiNettoAwal;
                } elseif ((float) $item->calc_total_bruto > 0 && abs((float) $item->calc_total_bruto - (float) $item->nilai_sesudah) > 0.01) {
                    $nilaiSebelum = (float) $item->calc_total_bruto;
                }
            }

            $nilaiSesudah = (float) ($item->nilai_sesudah ?? 0);
            $selisih = $nilaiSesudah - $nilaiSebelum;
            $nilaiSebelumFormat = 'Rp ' . number_format($nilaiSebelum, 0, ',', '.');

            return [
                'id_riwayat' => $item->id_riwayat,
                'id_perhitungan' => $item->id_perhitungan,
                'id_pegawai' => $item->id_pegawai,
                'nama_pegawai' => $item->nama_pegawai,
                'nip' => $item->nip,
                'profesi' => $item->profesi,
                'unit_kerja' => $item->unit_kerja,
                'total_sebelum_perubahan' => $nilaiSebelum,
                'total_sebelum_perubahan_format' => $nilaiSebelumFormat,
                'nilai_sebelum' => $nilaiSebelum,
                'nilai_sebelum_format' => $nilaiSebelumFormat,
                'nilai_sesudah' => $nilaiSesudah,
                'nilai_sesudah_format' => 'Rp ' . number_format($nilaiSesudah, 0, ',', '.'),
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
     * @OA\Get(
     *     path="/api/remunerasi/{id_pegawai}",
     *     tags={"Remunerasi"},
     *     summary="Menampilkan detail komponen remunerasi satu tenaga medis",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="id_periode", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil memuat detail remunerasi"),
     *     @OA\Response(response=404, description="Data tidak ditemukan")
     * )
     */
    public function show(Request $request, $id_pegawai)
    {
        $idPeriode = $request->query('id_periode');
        $periodeAktif = $idPeriode 
            ? PeriodeRemunerasi::find($idPeriode) 
            : PeriodeRemunerasi::latest('id_periode')->first();

        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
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
            'data' => $this->formatDetailPerhitunganPegawai($pegawai, $periodeAktif, $remunerasi),
        ], 200);
    }

    /**
     * Helper menyusun format detail perhitungan remunerasi yang konsisten
     * untuk GET /api/remunerasi/{id_pegawai}, PUT /api/remunerasi/{id_pegawai}, dan detailRiwayatPeriode
     */
    private function formatDetailPerhitunganPegawai(Pegawai $pegawai, ?PeriodeRemunerasi $periode, PerhitunganRemunerasi $remunerasi): array
    {
        $idPeriode = $periode?->id_periode ?? $remunerasi->id_periode;
        $namaPeriode = $periode?->nama_periode ?? ('Periode #' . $idPeriode);

        $excelDetails = DB::table('import_remunerasi_details')
            ->where('id_periode', $idPeriode)
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->get();

        $hasExcel = $excelDetails->isNotEmpty();
        $riBpjs = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $rjBpjs = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $raberIcu = (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa');
        $raber = (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa');
        $raberCombined = $raber + $raberIcu;

        $rjUmum = $hasExcel
            ? (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa')
            : max(0.0, (float) ($remunerasi->jasa_rajal ?? 0) - $rjBpjs);
        $riUmum = $hasExcel
            ? (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa')
            : max(0.0, (float) ($remunerasi->jasa_ranap ?? 0) - $riBpjs - $raberCombined);

        $totalBruto = (float) ($remunerasi->total_bruto ?? 0);
        $totalPajak = (float) ($remunerasi->total_pajak ?? 0);
        $totalDiterima = (float) ($remunerasi->total_diterima ?? 0);
        $totalDiterimaFormat = 'Rp ' . number_format($totalDiterima, 0, ',', '.');
        $potonganPengganti = (float) ($remunerasi->potongan_pengganti ?? 0);
        $jasaIgd = (float) ($remunerasi->jasa_igd ?? $remunerasi->jasa_jaga_visite ?? 0);
        $operasiOk = (float) max(0, ($remunerasi->jasa_operasi ?? 0) - ($remunerasi->jasa_operasi_mata ?? 0));

        $sumKomp = $rjUmum + $riUmum + $riBpjs + $rjBpjs + $raberCombined + $operasiOk
            + (float) ($remunerasi->jasa_operasi_mata ?? 0) + $jasaIgd
            + (float) ($remunerasi->jasa_anestesi ?? 0) + (float) ($remunerasi->insentif_eracs ?? 0)
            + (float) ($remunerasi->jasa_radiologi_xray ?? 0) + (float) ($remunerasi->jasa_radiologi_usg ?? 0)
            + (float) ($remunerasi->jasa_patologi_klinik ?? 0) + (float) ($remunerasi->jasa_ekokardiografi ?? 0)
            + (float) ($remunerasi->penyesuaian_kepantasan ?? 0);
        $effectiveBrutoFallback = $totalBruto > 0 ? $totalBruto : ($totalDiterima + $totalPajak);
        if ($sumKomp <= 0 && $effectiveBrutoFallback > 0) {
            $rjUmum = $effectiveBrutoFallback;
        }

        $jmlPasienKategori = [
            'rj_bpjs' => ((int) ($remunerasi->jumlah_pasien_rj_bpjs ?? 0)) ?: (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien'),
            'rj_umum' => ((int) ($remunerasi->jumlah_pasien_rj_umum ?? 0)) ?: (((int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien')) ?: (($sumKomp <= 0 && $effectiveBrutoFallback > 0) ? max(1, (int) ($remunerasi->total_pelayanan ?: $remunerasi->total_pasien ?: 1)) : 0)),
            'ri_bpjs' => ((int) ($remunerasi->jumlah_pasien_ri_bpjs ?? 0)) ?: (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien'),
            'ri_umum' => ((int) ($remunerasi->jumlah_pasien_ri_umum ?? 0)) ?: (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien'),
            'raber' => ((int) ($remunerasi->jumlah_pasien_raber ?? 0)) ?: (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien'),
            'operasi' => ((int) ($remunerasi->jumlah_pasien_operasi ?? 0)) ?: (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'),
            'anestesi' => (int) ($remunerasi->jumlah_pasien_anestesi ?? 0),
        ];

        return [
            'pegawai' => [
                'id_pegawai' => $pegawai->id_pegawai,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'nik' => $pegawai->nik,
                'nip' => $pegawai->nip,
                'profesi' => $pegawai->profesi,
                'unit_kerja' => $pegawai->unit_kerja,
            ],
            'periode' => [
                'id_periode' => (int) $idPeriode,
                'nama_periode' => $namaPeriode,
            ],
            'jumlah_pasien_rj_bpjs' => $jmlPasienKategori['rj_bpjs'],
            'jumlah_pasien_rj_umum' => $jmlPasienKategori['rj_umum'],
            'jumlah_pasien_ri_bpjs' => $jmlPasienKategori['ri_bpjs'],
            'jumlah_pasien_ri_umum' => $jmlPasienKategori['ri_umum'],
            'jumlah_pasien_raber' => $jmlPasienKategori['raber'],
            'jumlah_pasien_operasi' => $jmlPasienKategori['operasi'],
            'jumlah_pasien_anestesi' => $jmlPasienKategori['anestesi'],
            'rincian_remunerasi' => [
                'id_perhitungan' => $remunerasi->id_perhitungan,
                'total_pelayanan' => (int) ($remunerasi->total_pelayanan ?? 0),
                'total_pasien' => (int) ($remunerasi->total_pasien ?? 0),
                'jumlah_pasien_kategori' => $jmlPasienKategori,
                'komponen' => [
                    'jasa_rajal' => (float) ($remunerasi->jasa_rajal ?? $rjUmum),
                    'jasa_ranap' => (float) ($remunerasi->jasa_ranap ?? 0),
                    'jasa_operasi' => (float) ($remunerasi->jasa_operasi ?? 0),
                    'jasa_anestesi' => (float) ($remunerasi->jasa_anestesi ?? 0),
                    'insentif_eracs' => (float) ($remunerasi->insentif_eracs ?? 0),
                    'jasa_penunjang' => (float) ($remunerasi->jasa_penunjang ?? 0),
                    'jasa_jaga_visite' => (float) ($remunerasi->jasa_jaga_visite ?? $jasaIgd),
                    'jasa_igd' => $jasaIgd,
                    'jasa_radiologi_xray' => (float) ($remunerasi->jasa_radiologi_xray ?? 0),
                    'jasa_radiologi_usg' => (float) ($remunerasi->jasa_radiologi_usg ?? 0),
                    'jasa_patologi_klinik' => (float) ($remunerasi->jasa_patologi_klinik ?? 0),
                    'jasa_ekokardiografi' => (float) ($remunerasi->jasa_ekokardiografi ?? 0),
                    'jasa_operasi_mata' => (float) ($remunerasi->jasa_operasi_mata ?? 0),
                    'potongan_pengganti' => $potonganPengganti,
                    'pengurangan_jasa_pelayanan' => $potonganPengganti,
                    'penyesuaian_kepantasan' => (float) ($remunerasi->penyesuaian_kepantasan ?? 0),
                ],
                'total_bruto' => $totalBruto,
                'total_pajak' => $totalPajak,
                'total_diterima' => $totalDiterima,
                'total_diterima_format' => $totalDiterimaFormat,
                'status_verifikasi' => $remunerasi->status_perhitungan,
                'catatan' => $remunerasi->catatan_penyesuaian,
                'tanggal_perhitungan' => $remunerasi->tanggal_perhitungan,
            ],
            // 6 Blok konsisten dengan detailRiwayatPeriode & Dashboard Tenaga Medis
            'header' => [
                'id_periode' => (int) $idPeriode,
                'id_perhitungan' => (int) $remunerasi->id_perhitungan,
                'periode' => $namaPeriode,
                'tenaga_medis' => $pegawai->nama_pegawai,
                'profesi' => $pegawai->profesi,
                'total_diterima' => $totalDiterima,
                'total_diterima_format' => $totalDiterimaFormat,
            ],
            'identitas_dokter' => [
                'id_pegawai' => $pegawai->id_pegawai,
                'nama' => $pegawai->nama_pegawai,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'nama_dokter' => $pegawai->nama_pegawai,
                'nik' => $pegawai->nik,
                'profesi' => $pegawai->profesi,
            ],
            'jumlah_pasien_kategori' => $jmlPasienKategori,
            'data_excel' => [
                'rj_umum' => $rjUmum,
                'ri_umum' => $riUmum,
                'ri_bpjs' => $riBpjs,
                'rj_bpjs' => $rjBpjs,
                'raber_icu' => $raberIcu,
                'raber' => $raberCombined,
                'operasi_ok' => $operasiOk,
                'pasien' => $jmlPasienKategori,
            ],
            'tambahan_manual' => [
                'igd' => $jasaIgd,
                'anestesi' => (float) ($remunerasi->jasa_anestesi ?? 0),
                'eracs' => (float) ($remunerasi->insentif_eracs ?? 0),
                'radiologi_xray' => (float) ($remunerasi->jasa_radiologi_xray ?? 0),
                'radiologi_usg' => (float) ($remunerasi->jasa_radiologi_usg ?? 0),
                'patologi_klinik' => (float) ($remunerasi->jasa_patologi_klinik ?? 0),
                'ekokardiografi' => (float) ($remunerasi->jasa_ekokardiografi ?? 0),
                'operasi_mata' => (float) ($remunerasi->jasa_operasi_mata ?? 0),
                'jasa_kepantasan' => (float) ($remunerasi->penyesuaian_kepantasan ?? 0),
                'penyesuaian_remunerasi' => [
                    'nominal' => 0,
                    'alasan' => $remunerasi->catatan_penyesuaian,
                ],
            ],
            'pengurangan' => [
                'pengurangan_jasa_pelayanan' => $potonganPengganti,
                'pajak_pph21' => $totalPajak,
            ],
            'hasil_akhir' => [
                'total_bruto' => $totalBruto,
                'total_pajak' => $totalPajak,
                'total_diterima' => $totalDiterima,
                'total_diterima_format' => $totalDiterimaFormat,
            ],
        ];
    }

    /**
     * Hitung baseline nominal lama (total_diterima, fallback ke total_bruto - pajak / total_bruto / komponen / Excel)
     * SEBELUM perhitungan_remunerasi di-update agar total_sebelum_perubahan di riwayat tidak pernah tercatat Rp 0
     * ketika data perhitungan atau data Excel sebenarnya bernilai > 0.
     */
    private function resolveNilaiSebelumPerubahan(?PerhitunganRemunerasi $remun, int $idPeriode, Pegawai $pegawai): float
    {
        if ($remun) {
            $diterimaLama = (float) ($remun->total_diterima ?? 0);
            if ($diterimaLama > 0) {
                return $diterimaLama;
            }

            $brutoLama = (float) ($remun->total_bruto ?? 0);
            $pajakLama = (float) ($remun->total_pajak ?? 0);
            if ($brutoLama > 0) {
                return ($pajakLama > 0 && $brutoLama > $pajakLama)
                    ? ($brutoLama - $pajakLama)
                    : $brutoLama;
            }

            $sumKomponen = (float) ($remun->jasa_rajal ?? 0)
                + (float) ($remun->jasa_ranap ?? 0)
                + (float) ($remun->jasa_operasi ?? 0)
                + (float) ($remun->jasa_anestesi ?? 0)
                + (float) ($remun->insentif_eracs ?? 0)
                + (float) ($remun->jasa_penunjang ?? 0)
                + (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0)
                + (float) ($remun->penyesuaian_kepantasan ?? 0)
                - (float) ($remun->potongan_pengganti ?? 0);

            if ($sumKomponen > 0) {
                return round($sumKomponen * 0.95, 2);
            }
        }

        $excelRows = DB::table('import_remunerasi_details')
            ->where('id_periode', $idPeriode)
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->get();

        if ($excelRows->isNotEmpty()) {
            $brutoExcel = (float) $excelRows->sum('nominal_jasa');
            if ($brutoExcel > 0) {
                $profesiLower = strtolower($pegawai->profesi ?? '');
                if (str_contains($profesiLower, 'spesialis') && $brutoExcel < 5000000) {
                    $brutoExcel = 5000000;
                } elseif (str_contains($profesiLower, 'gigi') && $brutoExcel < 3500000) {
                    $brutoExcel = 3500000;
                }
                return round($brutoExcel * 0.95, 2);
            }
        }

        return 0.0;
    }

    /**
     * Inisialisasi nilai dasar dari import_remunerasi_details jika baris perhitungan_remunerasi baru dibuat
     * melalui pengajuan langsung sebelum simpanPerhitunganLengkap dipanggil.
     */
    private function buildInitialPerhitunganDefaults(Pegawai $pegawai, int $idPeriode, string $statusTarget): array
    {
        $excelDetails = DB::table('import_remunerasi_details')
            ->where('id_periode', $idPeriode)
            ->where('id_pegawai', $pegawai->id_pegawai)
            ->get();

        $totalPasienExcel = (int) $excelDetails->sum('jumlah_pasien');
        $jasaRajal = (float) $excelDetails->whereIn('kategori', ['rj_umum', 'rj_bpjs'])->sum('nominal_jasa');
        $jasaRanap = (float) $excelDetails->whereIn('kategori', ['ri_umum', 'ri_bpjs', 'raber', 'raber_icu'])->sum('nominal_jasa');
        $jasaOperasi = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');

        $totalBruto = $jasaRajal + $jasaRanap + $jasaOperasi;
        $penyesuaianKepantasan = 0.0;
        if ($totalBruto > 0) {
            $profesiLower = strtolower($pegawai->profesi ?? '');
            if (str_contains($profesiLower, 'spesialis') && $totalBruto < 5000000) {
                $penyesuaianKepantasan = 5000000 - $totalBruto;
                $totalBruto = 5000000;
            } elseif (str_contains($profesiLower, 'gigi') && $totalBruto < 3500000) {
                $penyesuaianKepantasan = 3500000 - $totalBruto;
                $totalBruto = 3500000;
            }
        }

        $totalPajak = $totalBruto * 0.05;
        $totalDiterima = $totalBruto - $totalPajak;

        $defaults = [
            'total_pelayanan' => $totalPasienExcel,
            'total_pasien' => $totalPasienExcel,
            'jasa_rajal' => $jasaRajal,
            'jasa_ranap' => $jasaRanap,
            'jasa_operasi' => $jasaOperasi,
            'penyesuaian_kepantasan' => $penyesuaianKepantasan,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'total_diterima' => $totalDiterima,
            'jenis_perhitungan' => 'reguler',
            'status_perhitungan' => $statusTarget,
            'tanggal_perhitungan' => now()->toDateString(),
        ];

        if (Schema::hasColumn('perhitungan_remunerasi', 'jumlah_pasien_rj_bpjs')) {
            $defaults['jumlah_pasien_rj_bpjs'] = (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien');
            $defaults['jumlah_pasien_rj_umum'] = (int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien');
            $defaults['jumlah_pasien_ri_bpjs'] = (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien');
            $defaults['jumlah_pasien_ri_umum'] = (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien');
            $defaults['jumlah_pasien_raber'] = (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien');
            $defaults['jumlah_pasien_operasi'] = (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien');
            $defaults['jumlah_pasien_anestesi'] = 0;
        }

        return $defaults;
    }

    /**
     * Memperbarui rincian komponen manual satu tenaga medis & menghitung ulang hasil akhir
     * PUT /api/remunerasi/{id_pegawai} atau PUT /api/remunerasi/{id_pegawai}/komponen
     */
    public function updateKomponen(Request $request, $id_pegawai)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'sometimes|nullable|exists:periode_remunerasi,id_periode',
            'igd' => 'sometimes|nullable|numeric|min:0',
            'jasa_igd' => 'sometimes|nullable|numeric|min:0',
            'igd_shift' => 'sometimes|nullable|numeric|min:0',
            'anestesi' => 'sometimes|nullable|numeric|min:0',
            'jasa_anestesi' => 'sometimes|nullable|numeric|min:0',
            'tarif_ok_operator' => 'sometimes|nullable|numeric|min:0',
            'eracs' => 'sometimes|nullable|numeric|min:0',
            'insentif_eracs' => 'sometimes|nullable|numeric|min:0',
            'eracs_tindakan' => 'sometimes|nullable|numeric|min:0',
            'radiologi_xray' => 'sometimes|nullable|numeric|min:0',
            'jasa_radiologi_xray' => 'sometimes|nullable|numeric|min:0',
            'xray_pasien' => 'sometimes|nullable|numeric|min:0',
            'radiologi_usg' => 'sometimes|nullable|numeric|min:0',
            'jasa_radiologi_usg' => 'sometimes|nullable|numeric|min:0',
            'usg_pasien' => 'sometimes|nullable|numeric|min:0',
            'patologi_klinik' => 'sometimes|nullable|numeric|min:0',
            'jasa_patologi_klinik' => 'sometimes|nullable|numeric|min:0',
            'patologi_tindakan' => 'sometimes|nullable|numeric|min:0',
            'ekokardiografi' => 'sometimes|nullable|numeric|min:0',
            'jasa_ekokardiografi' => 'sometimes|nullable|numeric|min:0',
            'eko_pasien' => 'sometimes|nullable|numeric|min:0',
            'operasi_mata' => 'sometimes|nullable|numeric|min:0',
            'jasa_operasi_mata' => 'sometimes|nullable|numeric|min:0',
            'operasi_mata_tindakan' => 'sometimes|nullable|numeric|min:0',
            'operasi_ok' => 'sometimes|nullable|numeric|min:0',
            'jasa_operasi_ok' => 'sometimes|nullable|numeric|min:0',
            'jasa_kepantasan' => 'sometimes|nullable|numeric|min:0',
            'penyesuaian_kepantasan' => 'sometimes|nullable|numeric|min:0',
            'nominal_penyesuaian' => 'sometimes|nullable|numeric',
            'pengurangan_jasa_pelayanan' => 'sometimes|nullable|numeric|min:0',
            'potongan_pengganti' => 'sometimes|nullable|numeric|min:0',
            'jumlah_pasien_rj_bpjs' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_rj_umum' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_ri_bpjs' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_ri_umum' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_raber' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_operasi' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_anestesi' => 'sometimes|nullable|integer|min:0',
            'jumlah_rj_bpjs' => 'sometimes|nullable|integer|min:0',
            'jumlah_rj_umum' => 'sometimes|nullable|integer|min:0',
            'jumlah_ri_bpjs' => 'sometimes|nullable|integer|min:0',
            'jumlah_ri_umum' => 'sometimes|nullable|integer|min:0',
            'jumlah_raber' => 'sometimes|nullable|integer|min:0',
            'jumlah_operasi' => 'sometimes|nullable|integer|min:0',
            'jumlah_anestesi' => 'sometimes|nullable|integer|min:0',
            'jumlah_pasien_kategori' => 'sometimes|nullable|array',
            'catatan_perubahan' => 'sometimes|nullable|string|max:500',
            'catatan_penyesuaian' => 'sometimes|nullable|string|max:500',
            'alasan_penyesuaian' => 'sometimes|nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validasi fleksibel jika penyesuaian_remunerasi dikirim berupa angka atau objek { nominal, alasan }
        $penyesuaianInput = $request->input('penyesuaian_remunerasi');
        if (is_array($penyesuaianInput) && isset($penyesuaianInput['nominal']) && !is_numeric($penyesuaianInput['nominal'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nominal penyesuaian remunerasi harus berupa angka.',
            ], 422);
        } elseif (!is_null($penyesuaianInput) && !is_array($penyesuaianInput) && !is_numeric($penyesuaianInput)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Format penyesuaian_remunerasi tidak valid.',
            ], 422);
        }

        $idPeriodeReq = $request->input('id_periode') ?? $request->query('id_periode');
        $periodeAktif = $idPeriodeReq
            ? PeriodeRemunerasi::find($idPeriodeReq)
            : PeriodeRemunerasi::orderBy('id_periode', 'desc')->first();

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Periode remunerasi tidak ditemukan.',
            ], 404);
        }

        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tenaga medis tidak ditemukan.',
            ], 404);
        }

        $role = $request->user()->role ?? 'super_admin';
        $defaultStatus = ($role === 'ketua_remunerasi') ? 'menunggu_verifikasi' : 'belum_diajukan';

        DB::beginTransaction();
        try {
            // Ambil kondisi SEBELUM update agar nilai lama (total_diterima / total_bruto / baseline Excel) tidak hilang menjadi Rp 0
            $existingRemun = PerhitunganRemunerasi::where('id_pegawai', $pegawai->id_pegawai)
                ->where('id_periode', $periodeAktif->id_periode)
                ->first();
            $nilaiSebelum = $this->resolveNilaiSebelumPerubahan($existingRemun, (int) $periodeAktif->id_periode, $pegawai);

            $remun = $existingRemun ?: PerhitunganRemunerasi::create(array_merge(
                [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'id_periode' => $periodeAktif->id_periode,
                ],
                $this->buildInitialPerhitunganDefaults($pegawai, (int) $periodeAktif->id_periode, $defaultStatus)
            ));

            $wasRecentlyCreated = ($existingRemun === null);

            // 1. Ambil Data Excel dari import_remunerasi_details (jika tersedia)
            $excelDetails = DB::table('import_remunerasi_details')
                ->where('id_periode', $periodeAktif->id_periode)
                ->where('id_pegawai', $pegawai->id_pegawai)
                ->get();

            $totalPasienExcel = (int) $excelDetails->sum('jumlah_pasien');

            if ($excelDetails->isNotEmpty()) {
                $jasaRajal = (float) $excelDetails->whereIn('kategori', ['rj_umum', 'rj_bpjs'])->sum('nominal_jasa');
                $jasaRanap = (float) $excelDetails->whereIn('kategori', ['ri_umum', 'ri_bpjs', 'raber', 'raber_icu'])->sum('nominal_jasa');
                $okExcel = (float) $excelDetails->where('kategori', 'ok')->sum('nominal_jasa');
            } else {
                $jasaRajal = (float) ($remun->jasa_rajal ?? 0);
                $jasaRanap = (float) ($remun->jasa_ranap ?? 0);
                $okExcel = (float) max(0, ($remun->jasa_operasi ?? 0) - ($remun->jasa_operasi_mata ?? 0));
            }

            if ($request->hasAny(['operasi_ok', 'jasa_operasi_ok'])) {
                $okExcel = (float) ($request->input('jasa_operasi_ok') ?? $request->input('operasi_ok') ?? 0);
            }

            // 2. Resolusi seluruh komponen manual (mendukung update sebagian / partial maupun penuh)
            if ($request->hasAny(['jasa_igd', 'igd'])) {
                $jasaIgd = (float) ($request->input('jasa_igd') ?? $request->input('igd') ?? 0);
            } elseif ($request->has('igd_shift')) {
                $jasaIgd = ((int) $request->input('igd_shift')) * 350000;
            } else {
                $jasaIgd = (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0);
            }

            if ($request->hasAny(['jasa_anestesi', 'anestesi'])) {
                $jasaAnestesi = (float) ($request->input('jasa_anestesi') ?? $request->input('anestesi') ?? 0);
            } elseif ($request->has('tarif_ok_operator')) {
                $jasaAnestesi = (((float) $request->input('tarif_ok_operator')) * 0.15) * 0.40;
            } else {
                $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
            }

            if ($request->hasAny(['insentif_eracs', 'eracs'])) {
                $insentifEracs = (float) ($request->input('insentif_eracs') ?? $request->input('eracs') ?? 0);
            } elseif ($request->has('eracs_tindakan')) {
                $insentifEracs = ((int) $request->input('eracs_tindakan')) * 100000;
            } else {
                $insentifEracs = (float) ($remun->insentif_eracs ?? 0);
            }

            if ($request->hasAny(['jasa_radiologi_xray', 'radiologi_xray'])) {
                $jasaXray = (float) ($request->input('jasa_radiologi_xray') ?? $request->input('radiologi_xray') ?? 0);
            } elseif ($request->has('xray_pasien')) {
                $jasaXray = ((int) $request->input('xray_pasien')) * 8000;
            } else {
                $jasaXray = (float) ($remun->jasa_radiologi_xray ?? 0);
            }

            if ($request->hasAny(['jasa_radiologi_usg', 'radiologi_usg'])) {
                $jasaUsg = (float) ($request->input('jasa_radiologi_usg') ?? $request->input('radiologi_usg') ?? 0);
            } elseif ($request->has('usg_pasien')) {
                $jasaUsg = ((int) $request->input('usg_pasien')) * 50000;
            } else {
                $jasaUsg = (float) ($remun->jasa_radiologi_usg ?? 0);
            }

            if ($request->hasAny(['jasa_patologi_klinik', 'patologi_klinik'])) {
                $jasaPatologi = (float) ($request->input('jasa_patologi_klinik') ?? $request->input('patologi_klinik') ?? 0);
            } elseif ($request->has('patologi_tindakan')) {
                $jasaPatologi = ((int) $request->input('patologi_tindakan')) * 2000;
            } else {
                $jasaPatologi = (float) ($remun->jasa_patologi_klinik ?? 0);
            }

            if ($request->hasAny(['jasa_ekokardiografi', 'ekokardiografi'])) {
                $jasaEko = (float) ($request->input('jasa_ekokardiografi') ?? $request->input('ekokardiografi') ?? 0);
            } elseif ($request->has('eko_pasien')) {
                $jasaEko = ((int) $request->input('eko_pasien')) * 75000;
            } else {
                $jasaEko = (float) ($remun->jasa_ekokardiografi ?? 0);
            }

            if ($request->hasAny(['jasa_operasi_mata', 'operasi_mata'])) {
                $jasaOpMata = (float) ($request->input('jasa_operasi_mata') ?? $request->input('operasi_mata') ?? 0);
            } elseif ($request->has('operasi_mata_tindakan')) {
                $jasaOpMata = ((int) $request->input('operasi_mata_tindakan')) * 260000;
            } else {
                $jasaOpMata = (float) ($remun->jasa_operasi_mata ?? 0);
            }

            if ($request->hasAny(['pengurangan_jasa_pelayanan', 'potongan_pengganti', 'penguranganJasa'])) {
                $penguranganJasa = (float) ($request->input('pengurangan_jasa_pelayanan')
                    ?? $request->input('potongan_pengganti')
                    ?? $request->input('penguranganJasa')
                    ?? 0);
            } else {
                $penguranganJasa = (float) ($remun->potongan_pengganti ?? 0);
            }

            $nominalPenyesuaian = 0.0;
            $alasanPenyesuaianInput = null;
            if (is_array($penyesuaianInput)) {
                $nominalPenyesuaian = (float) ($penyesuaianInput['nominal'] ?? 0);
                $alasanPenyesuaianInput = $penyesuaianInput['alasan'] ?? ($penyesuaianInput['catatan'] ?? null);
            } elseif (!is_null($penyesuaianInput) && is_numeric($penyesuaianInput)) {
                $nominalPenyesuaian = (float) $penyesuaianInput;
            } elseif ($request->filled('nominal_penyesuaian')) {
                $nominalPenyesuaian = (float) $request->input('nominal_penyesuaian');
            }

            $catatanBaru = $request->input('catatan_perubahan')
                ?? $request->input('catatan_penyesuaian')
                ?? $request->input('alasan_penyesuaian')
                ?? $alasanPenyesuaianInput;

            // 3. Hitung ulang Total Penunjang, Total Bruto, Jasa Kepantasan, Pajak (5%), & Total Diterima
            $jasaPenunjang = $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko;
            $jasaOperasiTotal = $okExcel + $jasaOpMata;

            $subTotalBruto = max(
                0,
                $jasaRajal + $jasaRanap + $jasaOperasiTotal + $jasaAnestesi
                + $insentifEracs + $jasaPenunjang + $jasaIgd
                + $nominalPenyesuaian - $penguranganJasa
            );

            if ($request->hasAny(['penyesuaian_kepantasan', 'jasa_kepantasan'])
                && ($request->input('penyesuaian_kepantasan') !== null || $request->input('jasa_kepantasan') !== null)) {
                $penyesuaianKepantasan = (float) ($request->input('penyesuaian_kepantasan') ?? $request->input('jasa_kepantasan') ?? 0);
                $totalBruto = $subTotalBruto + $penyesuaianKepantasan;
            } else {
                $penyesuaianKepantasan = 0.0;
                $totalBruto = $subTotalBruto;
                $profesiLower = strtolower($pegawai->profesi ?? '');
                if (str_contains($profesiLower, 'spesialis') && $totalBruto < 5000000) {
                    $penyesuaianKepantasan = 5000000 - $totalBruto;
                    $totalBruto = 5000000;
                } elseif (str_contains($profesiLower, 'gigi') && $totalBruto < 3500000) {
                    $penyesuaianKepantasan = 3500000 - $totalBruto;
                    $totalBruto = 3500000;
                }
            }

            $totalPajak = $totalBruto * 0.05;
            $totalDiterima = $totalBruto - $totalPajak;

            // Pertahankan alur status_perhitungan tanpa merusak antrean verifikasi
            $statusPerhitungan = $remun->status_perhitungan ?: $defaultStatus;
            if ($statusPerhitungan === 'perubahan_pengajuan') {
                $statusPerhitungan = $defaultStatus;
            }

            $updatePayload = [
                'total_pasien' => $totalPasienExcel > 0 ? $totalPasienExcel : max(1, (int) ($remun->total_pasien ?? 1)),
                'total_pelayanan' => max(1, (int) ($remun->total_pelayanan ?? 1)),
                'jasa_rajal' => $jasaRajal,
                'jasa_ranap' => $jasaRanap,
                'jasa_operasi' => $jasaOperasiTotal,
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
                'status_perhitungan' => $statusPerhitungan,
                'catatan_penyesuaian' => $catatanBaru !== null ? $catatanBaru : $remun->catatan_penyesuaian,
                'tanggal_perhitungan' => now()->toDateString(),
            ];

            // Simpan 7 kolom informasional jumlah pasien/tindakan (beserta dukungan alias payload Frontend; TIDAK mempengaruhi rumus nominal remunerasi)
            if (Schema::hasColumn('perhitungan_remunerasi', 'jumlah_pasien_rj_bpjs')) {
                $nestedPasien = is_array($request->input('jumlah_pasien_kategori'))
                    ? $request->input('jumlah_pasien_kategori')
                    : [];

                $pasienDefinitions = [
                    'jumlah_pasien_rj_bpjs' => [
                        'aliases' => ['jumlah_pasien_rj_bpjs', 'jumlah_rj_bpjs', 'pasien_rj_bpjs', 'rj_bpjs_pasien'],
                        'nested' => 'rj_bpjs',
                        'fallback' => fn () => (int) $excelDetails->where('kategori', 'rj_bpjs')->sum('jumlah_pasien'),
                    ],
                    'jumlah_pasien_rj_umum' => [
                        'aliases' => ['jumlah_pasien_rj_umum', 'jumlah_rj_umum', 'pasien_rj_umum', 'rj_umum_pasien'],
                        'nested' => 'rj_umum',
                        'fallback' => fn () => (int) $excelDetails->where('kategori', 'rj_umum')->sum('jumlah_pasien'),
                    ],
                    'jumlah_pasien_ri_bpjs' => [
                        'aliases' => ['jumlah_pasien_ri_bpjs', 'jumlah_ri_bpjs', 'pasien_ri_bpjs', 'ri_bpjs_pasien'],
                        'nested' => 'ri_bpjs',
                        'fallback' => fn () => (int) $excelDetails->where('kategori', 'ri_bpjs')->sum('jumlah_pasien'),
                    ],
                    'jumlah_pasien_ri_umum' => [
                        'aliases' => ['jumlah_pasien_ri_umum', 'jumlah_ri_umum', 'pasien_ri_umum', 'ri_umum_pasien'],
                        'nested' => 'ri_umum',
                        'fallback' => fn () => (int) $excelDetails->where('kategori', 'ri_umum')->sum('jumlah_pasien'),
                    ],
                    'jumlah_pasien_raber' => [
                        'aliases' => ['jumlah_pasien_raber', 'jumlah_raber', 'pasien_raber', 'raber_pasien'],
                        'nested' => 'raber',
                        'fallback' => fn () => (int) $excelDetails->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien'),
                    ],
                    'jumlah_pasien_operasi' => [
                        'aliases' => ['jumlah_pasien_operasi', 'jumlah_operasi', 'pasien_operasi', 'operasi_tindakan'],
                        'nested' => 'operasi',
                        'fallback' => fn () => (int) $excelDetails->where('kategori', 'ok')->sum('jumlah_pasien'),
                    ],
                    'jumlah_pasien_anestesi' => [
                        'aliases' => ['jumlah_pasien_anestesi', 'jumlah_anestesi', 'pasien_anestesi', 'anestesi_tindakan'],
                        'nested' => 'anestesi',
                        'fallback' => fn () => 0,
                    ],
                ];

                $sumPasien7 = 0;
                foreach ($pasienDefinitions as $colName => $def) {
                    $matched = false;
                    $resolvedVal = null;

                    foreach ($def['aliases'] as $aliasKey) {
                        if ($request->exists($aliasKey)) {
                            $matched = true;
                            $resolvedVal = $request->input($aliasKey);
                            break;
                        }
                    }

                    if (!$matched && array_key_exists($def['nested'], $nestedPasien)) {
                        $matched = true;
                        $resolvedVal = $nestedPasien[$def['nested']];
                    }

                    if ($matched) {
                        $updatePayload[$colName] = $resolvedVal !== null && $resolvedVal !== '' ? max(0, (int) $resolvedVal) : 0;
                    } elseif ($wasRecentlyCreated || ((int) ($remun->{$colName} ?? 0)) === 0) {
                        $fallbackCount = ($def['fallback'])();
                        $updatePayload[$colName] = $fallbackCount > 0 ? $fallbackCount : (int) ($remun->{$colName} ?? 0);
                    } else {
                        $updatePayload[$colName] = (int) ($remun->{$colName} ?? 0);
                    }

                    $sumPasien7 += (int) ($updatePayload[$colName] ?? 0);
                }

                if ($sumPasien7 > 0) {
                    $manualCountSum = ($jasaIgd > 0 ? max(1, (int) round($jasaIgd / 350000)) : 0)
                        + ($insentifEracs > 0 ? max(1, (int) round($insentifEracs / 100000)) : 0)
                        + ($jasaXray > 0 ? max(1, (int) round($jasaXray / 8000)) : 0)
                        + ($jasaUsg > 0 ? max(1, (int) round($jasaUsg / 50000)) : 0)
                        + ($jasaPatologi > 0 ? max(1, (int) round($jasaPatologi / 2000)) : 0)
                        + ($jasaEko > 0 ? max(1, (int) round($jasaEko / 75000)) : 0)
                        + ($jasaOpMata > 0 ? max(1, (int) round($jasaOpMata / 260000)) : 0);

                    $updatePayload['total_pasien'] = max(1, $sumPasien7);
                    $updatePayload['total_pelayanan'] = max(1, $sumPasien7 + $manualCountSum);
                }
            }

            $remun->update($updatePayload);

            // 4. Catat ke tabel riwayat_perubahan_remunerasi dengan nilai sebelum perubahan yang akurat
            if ((!$wasRecentlyCreated || $nilaiSebelum > 0) && abs($totalDiterima - $nilaiSebelum) > 0.01) {
                $auditRow = [
                    'id_perhitungan' => $remun->id_perhitungan,
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nilai_sebelum' => $nilaiSebelum,
                    'nilai_sesudah' => $totalDiterima,
                    'alasan_perubahan' => !empty($catatanBaru)
                        ? $catatanBaru
                        : 'Pembaruan rincian komponen remunerasi manual',
                    'diubah_oleh' => $request->user()->nama ?? $request->user()->email ?? $role,
                    'waktu_perubahan' => now(),
                ];
                if (Schema::hasColumn('riwayat_perubahan_remunerasi', 'total_sebelum_perubahan')) {
                    $auditRow['total_sebelum_perubahan'] = $nilaiSebelum;
                }
                DB::table('riwayat_perubahan_remunerasi')->insert($auditRow);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Rincian komponen remunerasi berhasil diperbarui dan dihitung ulang.',
                'data' => $this->formatDetailPerhitunganPegawai($pegawai, $periodeAktif, $remun->fresh()),
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui komponen remunerasi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/remunerasi/hitung",
     *     tags={"Remunerasi"},
     *     summary="Hitung Remunerasi Otomatis",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil menghitung"),
     *     @OA\Response(response=422, description="Validasi gagal")
     * )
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
     * @OA\Post(
     *     path="/api/remunerasi/ajukan",
     *     tags={"Remunerasi"},
     *     summary="Mengajukan Hasil Perhitungan untuk Verifikasi Ketua Remunerasi",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer"),
     *             @OA\Property(property="id_pegawai", type="string"),
     *             @OA\Property(property="id_pegawai_list", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil diajukan")
     * )
     */
    public function ajukanVerifikasi(Request $request, $id_pegawai = null)
    {
        $idPeriode = $request->input('id_periode') ?? $request->query('id_periode');
        $periodeAktif = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Periode remunerasi tidak ditemukan.'
            ], 404);
        }

        $targetIds = [];
        if ($id_pegawai) {
            $targetIds[] = $id_pegawai;
        }
        if ($request->filled('id_pegawai_list') && is_array($request->id_pegawai_list)) {
            $targetIds = array_merge($targetIds, $request->id_pegawai_list);
        }
        if ($request->filled('ids') && is_array($request->ids)) {
            $targetIds = array_merge($targetIds, $request->ids);
        }
        if ($request->filled('id_pegawai') && !is_array($request->id_pegawai)) {
            $targetIds[] = $request->id_pegawai;
        }

        $targetIds = array_unique(array_filter($targetIds));

        if (empty($targetIds)) {
            return $this->kirimSemuaVerifikasi($request);
        }

        $jumlahDiajukan = 0;

        foreach ($targetIds as $pegawaiId) {
            $pegawai = Pegawai::find($pegawaiId);
            if (!$pegawai) {
                continue;
            }

            $remun = PerhitunganRemunerasi::firstOrCreate(
                [
                    'id_pegawai' => $pegawaiId,
                    'id_periode' => $periodeAktif->id_periode,
                ],
                $this->buildInitialPerhitunganDefaults($pegawai, (int) $periodeAktif->id_periode, 'belum_diajukan')
            );

            if ($remun->status_perhitungan !== 'terverifikasi') {
                $remun->status_perhitungan = 'menunggu_verifikasi';
                $remun->save();
                $jumlahDiajukan++;
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil mengajukan {$jumlahDiajukan} data remunerasi tenaga medis untuk verifikasi Ketua Remunerasi.",
            'data' => [
                'id_periode' => $periodeAktif->id_periode,
                'jumlah_diajukan' => $jumlahDiajukan,
                'status_verifikasi' => 'menunggu_verifikasi'
            ]
        ], 200);
    }

    /**
     * @OA\Post(
     *     path="/api/remunerasi/kirim-semua",
     *     tags={"Remunerasi"},
     *     summary="Mengirim Seluruh Hasil Perhitungan ke Ketua Remunerasi",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil dikirim")
     * )
     */
    public function kirimSemuaVerifikasi(Request $request)
    {
        $idPeriode = $request->input('id_periode') ?? $request->query('id_periode');
        $periodeAktif = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        if (!$periodeAktif) {
            return response()->json([
                'status' => 'error',
                'message' => 'Periode remunerasi tidak ditemukan.'
            ], 404);
        }

        $dokterList = Pegawai::whereDoesntHave('akun', function ($q) {
            $q->whereIn('role', ['super_admin', 'ketua_remunerasi']);
        })->get();

        $jumlahDiajukan = 0;

        foreach ($dokterList as $pegawai) {
            $remun = PerhitunganRemunerasi::firstOrCreate(
                [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'id_periode' => $periodeAktif->id_periode,
                ],
                $this->buildInitialPerhitunganDefaults($pegawai, (int) $periodeAktif->id_periode, 'belum_diajukan')
            );

            if ($remun->status_perhitungan !== 'terverifikasi') {
                $remun->status_perhitungan = 'menunggu_verifikasi';
                $remun->save();
                $jumlahDiajukan++;
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Seluruh ({$jumlahDiajukan}) data remunerasi tenaga medis berhasil dikirim ke Ketua Remunerasi.",
            'data' => [
                'id_periode' => $periodeAktif->id_periode,
                'jumlah_diajukan' => $jumlahDiajukan,
                'status_verifikasi' => 'menunggu_verifikasi'
            ]
        ], 200);
    }

    /**
     * @OA\Put(
     *     path="/api/remunerasi/{id_pegawai}/reset",
     *     tags={"Remunerasi"},
     *     summary="Reset / Mengubah Nominal Remunerasi Pegawai",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer"),
     *             @OA\Property(property="total_diterima_baru", type="number"),
     *             @OA\Property(property="alasan_perubahan", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil direset")
     * )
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

        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        $targetIdPegawai = $pegawai?->id_pegawai ?? $id_pegawai;

        $remun = PerhitunganRemunerasi::where('id_pegawai', $targetIdPegawai)
            ->where('id_periode', $request->id_periode)
            ->first();

        if (!$remun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data perhitungan pegawai tidak ditemukan.'
            ], 404);
        }

        // Ambil nilai total_diterima (fallback ke total_bruto / komponen / Excel) SEBELUM perhitungan_remunerasi di-update
        $nilaiLama = $pegawai
            ? $this->resolveNilaiSebelumPerubahan($remun, (int) $request->id_periode, $pegawai)
            : (((float) ($remun->total_diterima ?? 0) > 0)
                ? (float) $remun->total_diterima
                : max(0.0, (float) ($remun->total_bruto ?? 0) - (float) ($remun->total_pajak ?? 0)));

        $nilaiBaru = (float) $request->total_diterima_baru;
        $role = $request->user()->role ?? 'super_admin';

        $statusSetelahReset = ($role === 'ketua_remunerasi') 
            ? 'menunggu_verifikasi' 
            : 'belum_diajukan';

        DB::beginTransaction();
        try {
            $auditInsert = [
                'id_perhitungan' => $remun->id_perhitungan,
                'id_pegawai' => $targetIdPegawai,
                'nilai_sebelum' => $nilaiLama,
                'nilai_sesudah' => $nilaiBaru,
                'alasan_perubahan' => $request->alasan_perubahan,
                'diubah_oleh' => $request->user()->nama ?? $request->user()->email ?? $role,
                'waktu_perubahan' => now(),
            ];
            if (Schema::hasColumn('riwayat_perubahan_remunerasi', 'total_sebelum_perubahan')) {
                $auditInsert['total_sebelum_perubahan'] = $nilaiLama;
            }
            DB::table('riwayat_perubahan_remunerasi')->insert($auditInsert);

            $remun->total_diterima = $nilaiBaru;
            $remun->status_perhitungan = $statusSetelahReset;
            $remun->catatan_penyesuaian = $request->alasan_perubahan;
            $remun->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Nilai remunerasi berhasil disesuaikan dan dicatat ke riwayat audit.',
                'data' => [
                    'id_pegawai' => $targetIdPegawai,
                    'total_sebelum_perubahan' => $nilaiLama,
                    'total_sebelum_perubahan_format' => 'Rp ' . number_format($nilaiLama, 0, ',', '.'),
                    'nilai_sebelum' => $nilaiLama,
                    'nilai_sebelum_format' => 'Rp ' . number_format($nilaiLama, 0, ',', '.'),
                    'nilai_sesudah' => $nilaiBaru,
                    'nilai_sesudah_format' => 'Rp ' . number_format($nilaiBaru, 0, ',', '.'),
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
     * @OA\Put(
     *     path="/api/remunerasi/{id_pegawai}/penyesuaian",
     *     tags={"Remunerasi"},
     *     summary="Alias penyesuaian (backward compatibility)",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Berhasil disesuaikan")
     * )
     */
    public function penyesuaian(Request $request, $id_pegawai)
    {
        return $this->resetPerhitungan($request, $id_pegawai);
    }

    /**
     * @OA\Post(
     *     path="/api/remunerasi/{id_pegawai}/verifikasi",
     *     tags={"Remunerasi"},
     *     summary="Memverifikasi & Menyetujui Hasil Perhitungan",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer"),
     *             @OA\Property(property="catatan", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil diverifikasi")
     * )
     */
    public function verifikasi(Request $request, $id_pegawai)
    {
        $idPeriode = $request->input('id_periode') ?? $request->query('id_periode');
        $catatan = $request->input('catatan');

        $remun = PerhitunganRemunerasi::where('id_pegawai', $id_pegawai)
            ->when($idPeriode, fn($q) => $q->where('id_periode', $idPeriode))
            ->orderByDesc('id_periode')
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

        // Kirim otomatis PDF Slip Remunerasi terenkripsi NIK via WhatsApp tanpa menggagalkan verifikasi jika WA bermasalah
        $waResult = null;
        try {
            $waRequest = Request::create('/api/remunerasi/pengiriman/kirim', 'POST', [
                'id_periode' => $remun->id_periode,
                'id_pegawai_list' => [$remun->id_pegawai],
                'kirim_semua' => false,
            ]);
            $waRequest->setUserResolver($request->getUserResolver());

            $waResponse = app(PengirimanRemunerasiController::class)->kirim($waRequest);
            $decodedWa = json_decode((string) $waResponse->getContent(), true);
            $waResult = is_array($decodedWa) ? ($decodedWa['data'] ?? $decodedWa) : null;

            if ($waResponse->getStatusCode() >= 400) {
                Log::error("Pengiriman PDF Slip Remunerasi WA mengembalikan HTTP {$waResponse->getStatusCode()} saat verifikasi pegawai {$remun->id_pegawai}: " . $waResponse->getContent());
            }
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim PDF Slip Remunerasi via WhatsApp saat verifikasi pegawai {$remun->id_pegawai}: " . $e->getMessage());
            $waResult = [
                'status_pengiriman' => 'gagal',
                'error' => $e->getMessage(),
            ];
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Hasil perhitungan remunerasi berhasil diverifikasi dan disetujui.',
            'data' => [
                'id_pegawai' => $remun->id_pegawai,
                'id_periode' => (int) $remun->id_periode,
                'status_verifikasi' => 'terverifikasi',
                'catatan' => $remun->catatan_penyesuaian,
                'whatsapp' => $waResult,
            ]
        ], 200);
    }

    /**
     * @OA\Post(
     *     path="/api/remunerasi/{id_pegawai}/tolak",
     *     tags={"Remunerasi"},
     *     summary="Menolak / Mengembalikan Pengajuan Remunerasi untuk Direvisi",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id_pegawai", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer"),
     *             @OA\Property(property="catatan_revisi", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil dikembalikan")
     * )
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
     * @OA\Post(
     *     path="/api/remunerasi/verifikasi-semua",
     *     tags={"Remunerasi"},
     *     summary="Verifikasi Semua Hasil Perhitungan Periode Terpilih Sekaligus",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="id_periode", type="integer"),
     *             @OA\Property(property="catatan", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil diverifikasi massal")
     * )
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

        $verifiedPegawaiIds = (clone $query)->pluck('id_pegawai')->filter()->unique()->values()->all();
        $totalData = (clone $query)->count();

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

        // Kirim otomatis PDF Slip Remunerasi via WhatsApp untuk seluruh pegawai yang baru diverifikasi pada periode ini
        $waResult = null;
        try {
            $waPayload = [
                'id_periode' => $request->id_periode,
            ];
            if (!empty($verifiedPegawaiIds)) {
                $waPayload['id_pegawai_list'] = $verifiedPegawaiIds;
                $waPayload['kirim_semua'] = false;
            } else {
                $waPayload['kirim_semua'] = true;
            }

            $waRequest = Request::create('/api/remunerasi/pengiriman/kirim', 'POST', $waPayload);
            $waRequest->setUserResolver($request->getUserResolver());

            $waResponse = app(PengirimanRemunerasiController::class)->kirim($waRequest);
            $decodedWa = json_decode((string) $waResponse->getContent(), true);
            $waResult = is_array($decodedWa) ? ($decodedWa['data'] ?? $decodedWa) : null;

            if ($waResponse->getStatusCode() >= 400) {
                Log::error("Pengiriman massal PDF Slip Remunerasi WA mengembalikan HTTP {$waResponse->getStatusCode()} pada periode {$request->id_periode}: " . $waResponse->getContent());
            }
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim PDF Slip Remunerasi massal via WhatsApp pada periode {$request->id_periode}: " . $e->getMessage());
            $waResult = [
                'status_pengiriman' => 'gagal',
                'error' => $e->getMessage(),
            ];
        }

        return response()->json([
            'status' => 'success',
            'message' => "Sebanyak {$totalData} data perhitungan remunerasi berhasil diverifikasi sekaligus.",
            'data' => [
                'id_periode' => (int) $request->id_periode,
                'total_terverifikasi' => $totalData,
                'whatsapp' => $waResult,
            ]
        ], 200);
    }
}