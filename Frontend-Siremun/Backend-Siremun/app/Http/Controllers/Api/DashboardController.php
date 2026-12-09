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
            // Field ringkasan top-level untuk kompatibilitas kartu DashboardUser
            'id_periode' => (int) $periode->id_periode,
            'id_perhitungan' => (int) $remun->id_perhitungan,
            'periode' => $namaPeriode,
            'total_remunerasi' => $totalDiterima,
            'total_remunerasi_format' => $totalDiterimaFormat,
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'status_perhitungan' => 'terverifikasi',
            // 6 Blok identik dengan detailRiwayatPeriode di RemunerasiController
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

        // 2. Data Pelayanan & Tindakan Berdasarkan Periode Terpilih
        $queryTindakan = Pelayanan::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode));

        $totalTindakan = (int) $queryTindakan->sum('jumlah_tindakan');
        $totalPasien = (int) $queryTindakan->sum('jumlah_pasien');
        $daftarTindakan = $queryTindakan->get();

        $detailTindakan = [
            'periode' => $periode?->nama_periode ?? '-',
            'total_tindakan' => $totalTindakan,
            'total_pasien' => $totalPasien,
            'status_tindakan' => [
                'tervalidasi' => (int) (clone $queryTindakan)->where('status_validasi', 'valid')->sum('jumlah_tindakan'),
                'menunggu_validasi' => (int) (clone $queryTindakan)->where('status_validasi', 'pending')->sum('jumlah_tindakan'),
            ],
            'rincian_tindakan' => $daftarTindakan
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

        // Jika sudah terverifikasi, sertakan juga 6 blok di root data agar langsung kompatibel dengan CardProfilDokter & RincianRemunerasi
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
     * Logika Agregasi Data Pelayanan & Grafik (Ketua Remunerasi & Super Admin)
     */
    private function getStatistikPelayananDashboard(Request $request, string $roleTitle)
    {
        // 1. Tentukan Periode Aktif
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

        $queryPelayanan = Pelayanan::where('id_periode', $periodeAktif->id_periode);

        // 2. Ringkasan Total Pelayanan & Pasien
        $totalPelayanan = (int) $queryPelayanan->sum('jumlah_tindakan');
        $totalPasien = (int) $queryPelayanan->sum('jumlah_pasien');

        // 3. Ambil Daftar Seluruh Pelayanan Berdasarkan Kuantitas Tindakan (Bentuk Array/List)
        $queryStatistik = Pelayanan::select(
            'jenis_tindakan',
            'sumber_data as kategori',
            DB::raw('SUM(jumlah_tindakan) as total_pelayanan'),
            DB::raw('SUM(jumlah_pasien) as total_pasien')
        )
            ->where('id_periode', $periodeAktif->id_periode)
            ->groupBy('jenis_tindakan', 'sumber_data');

        // List Array Lengkap (Diurutkan dari Tertinggi ke Terendah)
        $pelayananTertinggiList = (clone $queryStatistik)
            ->orderByDesc('total_pelayanan')
            ->get();

        // List Array Lengkap (Diurutkan dari Terendah ke Tertinggi)
        $pelayananTerendahList = (clone $queryStatistik)
            ->orderBy('total_pelayanan', 'asc')
            ->get();

        // 4. Data Distribusi Grafik Kategori (5 Layanan Utama)
        $kategoriList = ['Rawat Jalan', 'Rawat Inap', 'Operasi', 'Anestesi', 'Pelayanan Khusus'];
        $distribusiKategori = [];

        foreach ($kategoriList as $kategori) {
            $jumlah = (int) Pelayanan::where('id_periode', $periodeAktif->id_periode)
                ->where('sumber_data', $kategori)
                ->sum('jumlah_tindakan');

            $distribusiKategori[] = [
                'kategori' => $kategori,
                'jumlah_tindakan' => $jumlah
            ];
        }

        // 5. Tren Pelayanan Bulanan (Grafik Multi-Periode)
        $trenBulanan = PeriodeRemunerasi::orderBy('id_periode', 'asc')
            ->take(6)
            ->get()
            ->map(function ($p) {
                return [
                    'id_periode' => $p->id_periode,
                    'nama_periode' => $p->nama_periode,
                    'total_pelayanan' => (int) Pelayanan::where('id_periode', $p->id_periode)->sum('jumlah_tindakan'),
                ];
            });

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
                    'total_kategori_pelayanan' => count($kategoriList),
                    // Menyediakan objek tunggal peringkat 1
                    'pelayanan_tertinggi' => $pelayananTertinggiList->first() ? [
                        'jenis_tindakan' => $pelayananTertinggiList->first()->jenis_tindakan,
                        'total' => (int) $pelayananTertinggiList->first()->total_pelayanan,
                    ] : null,
                    'pelayanan_terendah' => $pelayananTerendahList->first() ? [
                        'jenis_tindakan' => $pelayananTerendahList->first()->jenis_tindakan,
                        'total' => (int) $pelayananTerendahList->first()->total_pelayanan,
                    ] : null,
                ],
                // Kembalikan Array/List Lengkap agar komponen tabel/list frontend kembali terisi semua
                'statistik_pelayanan_tertinggi' => $pelayananTertinggiList,
                'statistik_pelayanan_terendah' => $pelayananTerendahList,
                'grafik' => [
                    'labels' => $trenBulanan->pluck('nama_periode'),
                    'series_tren' => $trenBulanan->pluck('total_pelayanan'),
                    'distribusi_kategori' => $distribusiKategori,
                    'tren_bulanan' => $trenBulanan
                ],
                'grafik_pelayanan' => [
                    'labels' => $trenBulanan->pluck('nama_periode'),
                    'series_total_tindakan' => $trenBulanan->pluck('total_pelayanan'),
                ]
            ]
        ], 200);
    }
}