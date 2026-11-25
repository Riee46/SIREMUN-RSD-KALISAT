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
     * HALAMAN 1: Daftar Riwayat Periode Terverifikasi (Dikelompokkan per Tahun)
     * - Tenaga Medis (role: user): Otomatis mengambil riwayat miliknya sendiri.
     * - Super Admin & Ketua Remunerasi: Mengambil riwayat milik pegawai berdasarkan query ?id_pegawai=...
     */
    public function riwayatPeriodeUnified(Request $request)
    {
        $akun = $request->user();
        $role = $akun->role ?? 'user';

        // Tentukan target id_pegawai berdasarkan role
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
            $idPegawai = $request->query('id_pegawai');
            if (!$idPegawai) {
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

        // Hanya ambil data remunerasi yang SUDAH DIVERIFIKASI Ketua Remunerasi
        $verifiedList = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $idPegawai)
            ->where('status_perhitungan', 'terverifikasi')
            ->orderBy('id_periode', 'desc')
            ->get();

        // Kelompokkan daftar periode berdasarkan tahun (sesuai UI Daftar Periode)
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
     * HALAMAN 2: Rincian Remunerasi per Periode (Saat tombol "Lihat rincian ->" diklik)
     * Mengembalikan 5 blok kolom tabel horizontal sesuai desain UI/UX
     */
    public function detailRiwayatPeriode(Request $request, $id_periode)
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
        } else {
            $idPegawai = $request->query('id_pegawai');
        }

        if (!$idPegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter id_pegawai wajib disertakan.'
            ], 422);
        }

        $pegawai = Pegawai::find($idPegawai);
        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tenaga medis tidak ditemukan.'
            ], 404);
        }

        $remun = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $idPegawai)
            ->where('id_periode', $id_periode)
            ->where('status_perhitungan', 'terverifikasi')
            ->first();

        if (!$remun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Rincian riwayat remunerasi tidak ditemukan atau belum diverifikasi.'
            ], 404);
        }

        // Ambil rincian per kategori sheet Excel dari tabel import_remunerasi_details
        $excelDetails = DB::table('import_remunerasi_details')
            ->where('id_periode', $id_periode)
            ->where('id_pegawai', $idPegawai)
            ->get();

        $rjUmum = (float) $excelDetails->where('kategori', 'rj_umum')->sum('nominal_jasa');
        $riUmum = (float) $excelDetails->where('kategori', 'ri_umum')->sum('nominal_jasa');
        $riBpjs = (float) $excelDetails->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $rjBpjs = (float) $excelDetails->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $raberIcu = (float) $excelDetails->where('kategori', 'raber_icu')->sum('nominal_jasa');
        $raber = (float) $excelDetails->where('kategori', 'raber')->sum('nominal_jasa');

        $namaPeriode = $remun->periode->nama_periode ?? ('Periode #' . $id_periode);

        return response()->json([
            'status' => 'success',
            'message' => 'Rincian riwayat remunerasi berhasil dimuat.',
            'data' => [
                // Kartu Ringkasan Header Atas
                'header' => [
                    'id_periode' => (int) $id_periode,
                    'periode' => $namaPeriode,
                    'tenaga_medis' => $pegawai->nama_pegawai,
                    'profesi' => $pegawai->profesi,
                    'total_diterima' => (float) $remun->total_diterima,
                    'total_diterima_format' => 'Rp ' . number_format($remun->total_diterima, 0, ',', '.'),
                ],
                // Blok 1: Identitas Dokter (Read Only)
                'identitas_dokter' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_dokter' => $pegawai->nama_pegawai,
                    'nik' => $pegawai->nik,
                    'profesi' => $pegawai->profesi,
                ],
                // Blok 2: Data Excel (Read Only)
                'data_excel' => [
                    'rj_umum' => $rjUmum,
                    'ri_umum' => $riUmum,
                    'ri_bpjs' => $riBpjs,
                    'rj_bpjs' => $rjBpjs,
                    'raber_icu' => $raberIcu,
                    'raber' => $raber,
                    'operasi_ok' => (float) max(0, ($remun->jasa_operasi ?? 0) - ($remun->jasa_operasi_mata ?? 0)),
                ],
                // Blok 3: Tambahan Manual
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
                // Blok 4: Pengurangan
                'pengurangan' => [
                    'pengurangan_jasa_pelayanan' => 0,
                    'pajak_pph21' => (float) ($remun->total_pajak ?? 0),
                ],
                // Blok 5: Preview Hasil Akhir
                'hasil_akhir' => [
                    'total_bruto' => (float) ($remun->total_bruto ?? 0),
                    'total_pajak' => (float) ($remun->total_pajak ?? 0),
                    'total_diterima' => (float) ($remun->total_diterima ?? 0),
                    'total_diterima_format' => 'Rp ' . number_format($remun->total_diterima, 0, ',', '.'),
                ]
            ]
        ], 200);
    }

    /**
     * Alias backward-compatibility untuk endpoint riwayat lama
     */
    public function riwayatSaya(Request $request)
    {
        return $this->riwayatPeriodeUnified($request);
    }

    public function riwayatSetiapPeriode(Request $request)
    {
        return $this->riwayatPeriodeUnified($request);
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
     * Mengajukan Verifikasi Remunerasi (Mendukung 1 Pegawai maupun Banyak Pegawai Sekaligus)
     * POST /api/remunerasi/{id_pegawai}/ajukan  atau  POST /api/remunerasi/ajukan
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

        // Kumpulkan target id_pegawai (bisa dari URL parameter atau array body)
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

        // Jika tidak ada ID spesifik yang dikirim, ajukan seluruh tenaga medis yang masih 'belum_diajukan'
        if (empty($targetIds)) {
            return $this->kirimSemuaVerifikasi($request);
        }

        $jumlahDiajukan = 0;

        foreach ($targetIds as $pegawaiId) {
            $pegawai = Pegawai::find($pegawaiId);
            if (!$pegawai) {
                continue;
            }

            // Pastikan record perhitungan tersedia agar dokter selain dr. Budi Santoso juga bisa diajukan
            $remun = PerhitunganRemunerasi::firstOrCreate(
                [
                    'id_pegawai' => $pegawaiId,
                    'id_periode' => $periodeAktif->id_periode,
                ],
                [
                    'total_pelayanan' => 0,
                    'total_pasien' => 0,
                    'total_bruto' => 0,
                    'total_pajak' => 0,
                    'total_diterima' => 0,
                    'jenis_perhitungan' => 'reguler',
                    'status_perhitungan' => 'belum_diajukan',
                    'tanggal_perhitungan' => now()->toDateString(),
                ]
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
     * Mengirim SEMUA data remunerasi tenaga medis pada periode aktif ke Ketua Remunerasi
     * POST /api/remunerasi/kirim-semua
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

        // Ambil seluruh tenaga medis (mengecualikan super_admin dan ketua_remunerasi)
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
                [
                    'total_pelayanan' => 0,
                    'total_pasien' => 0,
                    'total_bruto' => 0,
                    'total_pajak' => 0,
                    'total_diterima' => 0,
                    'jenis_perhitungan' => 'reguler',
                    'status_perhitungan' => 'belum_diajukan',
                    'tanggal_perhitungan' => now()->toDateString(),
                ]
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
