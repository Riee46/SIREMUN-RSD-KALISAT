<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelayanan;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Ambil Daftar Seluruh Periode (Untuk Selector / Navigasi Bulan di Frontend)
     */
    public function listPeriode()
    {
        $periode = PeriodeRemunerasi::orderBy('tanggal_mulai', 'asc')->get([
            'id_periode',
            'nama_periode',
            'tanggal_mulai',
            'tanggal_selesai'
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar periode berhasil dimuat',
            'data' => $periode
        ], 200);
    }

    /**
     * Dashboard Pegawai / Tenaga Medis (Role: user)
     */
    public function userDashboard(Request $request)
    {
        $user = $request->user()->load('pegawai');
        $idPegawai = $user->id_pegawai ?? $user->pegawai?->id_pegawai;

        $idPeriodeParam = $request->query('id_periode');
        $periode = $idPeriodeParam
            ? PeriodeRemunerasi::find($idPeriodeParam)
            : PeriodeRemunerasi::latest('id_periode')->first();

        // 1. Data Informasi Pegawai SIMPEG
        $infoPegawai = [
            'id_pegawai' => $idPegawai,
            'nama' => $user->pegawai?->nama_pegawai ?? 'Tenaga Medis',
            'nik' => $user->nik,
            'nip' => $user->nip,
            'no_hp' => $user->nomor_whatsapp,
            'email' => $user->email,
            'profesi' => $user->pegawai?->profesi ?? '-',
            'jabatan' => $user->pegawai?->jabatan ?? 'Tenaga Medis',
            'unit_kerja' => $user->pegawai?->unit_kerja ?? '-',
        ];

        // 2. Data Pelayanan & Tindakan Berdasarkan Periode Terpilih
        $queryTindakan = Pelayanan::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode));

        $totalTindakan = (int) $queryTindakan->sum('jumlah_tindakan');
        $totalPasien = (int) $queryTindakan->sum('jumlah_pasien');
        $daftarTindakan = $queryTindakan->get();

        $detailTindakan = [
            'total_tindakan' => $totalTindakan,
            'total_pasien' => $totalPasien,
            'status_tindakan' => [
                'tervalidasi' => (int) (clone $queryTindakan)->where('status_validasi', 'valid')->sum('jumlah_tindakan'),
                'menunggu_validasi' => (int) (clone $queryTindakan)->where('status_validasi', 'pending')->sum('jumlah_tindakan'),
            ],
            'rincian_tindakan' => $daftarTindakan
        ];

        // 3. Rincian Remunerasi Sesuai Periode Terpilih
        $remunerasi = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->first();

        $totalBruto = $remunerasi ? (float) $remunerasi->total_bruto : 0;
        $totalPajak = $remunerasi ? (float) $remunerasi->total_pajak : 0;
        $totalDiterima = $remunerasi ? (float) $remunerasi->total_diterima : 0;

        $rincianRemunerasi = [
            'id_periode' => $periode?->id_periode,
            'periode' => $periode?->nama_periode ?? '-',
            'total_remunerasi' => $totalDiterima,
            'total_remunerasi_format' => 'Rp' . number_format($totalDiterima, 0, ',', '.'),
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'status_perhitungan' => $remunerasi?->status_perhitungan ?? 'belum_ada',
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Tenaga Medis berhasil dimuat',
            'data' => [
                'pegawai' => $infoPegawai,
                'periode_terpilih' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                ] : null,
                'detail_tindakan' => $detailTindakan,
                'rincian_remunerasi' => $rincianRemunerasi,
            ]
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

        // 3. Pelayanan Tertinggi & Terendah Berdasarkan Jenis Tindakan
        $statistikTindakan = Pelayanan::select('jenis_tindakan', DB::raw('SUM(jumlah_tindakan) as total_tindakan'))
            ->where('id_periode', $periodeAktif->id_periode)
            ->groupBy('jenis_tindakan')
            ->orderBy('total_tindakan', 'desc')
            ->get();

        $pelayananTertinggi = $statistikTindakan->first() ? [
            'jenis_tindakan' => $statistikTindakan->first()->jenis_tindakan,
            'total' => (int) $statistikTindakan->first()->total_tindakan,
        ] : null;

        $pelayananTerendah = ($statistikTindakan->count() > 1) ? [
            'jenis_tindakan' => $statistikTindakan->last()->jenis_tindakan,
            'total' => (int) $statistikTindakan->last()->total_tindakan,
        ] : $pelayananTertinggi;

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

        // 5. Tren Pelayanan Bulanan (Grafik Multi-Periode untuk Sumbu X & Y Frontend)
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
                'periode_terpilih' => [
                    'id_periode' => $periodeAktif->id_periode,
                    'nama_periode' => $periodeAktif->nama_periode,
                    'tanggal_mulai' => $periodeAktif->tanggal_mulai,
                    'tanggal_selesai' => $periodeAktif->tanggal_selesai,
                ],
                'ringkasan' => [
                    'total_pelayanan' => $totalPelayanan,
                    'total_pasien' => $totalPasien,
                    'pelayanan_tertinggi' => $pelayananTertinggi,
                    'pelayanan_terendah' => $pelayananTerendah,
                ],
                'grafik' => [
                    'labels' => $trenBulanan->pluck('nama_periode'),
                    'series_tren' => $trenBulanan->pluck('total_pelayanan'),
                    'distribusi_kategori' => $distribusiKategori,
                    'tren_bulanan' => $trenBulanan
                ]
            ]
        ], 200);
    }
}