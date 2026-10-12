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
     * Ambil Daftar Seluruh Periode (Untuk Dropdown / Navigasi Bulan di Frontend)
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
        $idPegawai = $user->id_pegawai ?? 'PEG-001';

        $idPeriodeParam = $request->query('id_periode');
        $periode = $idPeriodeParam
            ? PeriodeRemunerasi::find($idPeriodeParam)
            : PeriodeRemunerasi::latest('id_periode')->first();

        // 1. Data Informasi Pegawai
        $infoPegawai = [
            'nama' => $user->pegawai?->nama_pegawai ?? 'dr. Budi Santoso, Sp.A',
            'nip' => $user->nip,
            'no_hp' => $user->nomor_whatsapp ?? '081234567891',
            'email' => $user->email ?? 'budi@rsdkalisat.com',
            'jenis_kelamin' => 'Laki-Laki',
            'profesi' => $user->pegawai?->profesi ?? 'Dokter Spesialis Anak',
            'jabatan' => $user->pegawai?->jabatan ?? 'Tenaga Medis',
            'unit_kerja' => $user->pegawai?->unit_kerja ?? 'Poli Anak',
            'masa_kerja' => '4 Tahun 7 Bulan',
        ];

        // 2. Data Detail Tindakan Berdasarkan Periode Terpilih
        $tindakanValid = Pelayanan::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->where('status_validasi', 'valid')
            ->sum('jumlah_tindakan');

        $totalTindakan = (int) $tindakanValid;

        $detailTindakan = [
            'persentase_capaian' => $totalTindakan > 15 ? 85 : 75,
            'status_tindakan' => [
                'terverifikasi' => $totalTindakan,
                'menunggu_verifikasi' => 3,
                'perlu_perbaikan' => 1,
            ]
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
            'komponen' => [
                'tunjangan_kinerja' => (int) ($totalDiterima * 0.6),
                'tunjangan_kehadiran' => (int) ($totalDiterima * 0.2),
                'tunjangan_jabatan' => (int) ($totalDiterima * 0.1),
                'tunjangan_lainnya' => (int) ($totalDiterima * 0.1),
            ]
        ];

        // 4. Data Tren Grafik Kinerja Dokter
        $grafikKinerja = [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep'],
            'series_target' => [15, 15, 16, 16, 17, 17, 18, 18, 18],
            'series_capaian' => [14, 15, 17, 16, 18, 17, 16, 18, 19],
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard User berhasil dimuat',
            'data' => [
                'pegawai' => $infoPegawai,
                'detail_tindakan' => $detailTindakan,
                'rincian_remunerasi' => $rincianRemunerasi,
                'grafik_kinerja' => $grafikKinerja,
            ]
        ], 200);
    }

    /**
     * Dashboard Ketua Remunerasi (Role: ketua_remunerasi)
     */
    public function ketuaDashboard(Request $request)
    {
        $idPeriodeParam = $request->query('id_periode');
        $periode = $idPeriodeParam
            ? PeriodeRemunerasi::find($idPeriodeParam)
            : PeriodeRemunerasi::latest('id_periode')->first();

        // 1. Query Agregasi Statistik Pelayanan
        $queryStatistik = Pelayanan::select(
            'pelayanan.id_pegawai',
            'pegawai.nama_pegawai',
            'pelayanan.jenis_tindakan',
            DB::raw('SUM(pelayanan.jumlah_tindakan) as total_pelayanan')
        )
            ->join('pegawai', 'pelayanan.id_pegawai', '=', 'pegawai.id_pegawai')
            ->when($periode, fn($q) => $q->where('pelayanan.id_periode', $periode->id_periode))
            ->groupBy('pelayanan.id_pegawai', 'pegawai.nama_pegawai', 'pelayanan.jenis_tindakan');

        $pelayananTertinggi = (clone $queryStatistik)
            ->orderByDesc('total_pelayanan')
            ->limit(5)
            ->get();

        $pelayananTerendah = (clone $queryStatistik)
            ->orderBy('total_pelayanan', 'asc')
            ->limit(5)
            ->get();

        // 2. Data Tren Grafik Pelayanan Rumah Sakit (Untuk grafik di dashboard FE)
        $grafikPelayanan = [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep'],
            'series_total_tindakan' => [65, 70, 72, 75, 78, 80, 82, 85, 88],
            'series_tindakan_tervalidasi' => [60, 68, 70, 72, 75, 77, 80, 82, 85],
        ];

        // 3. Ringkasan Total Pelayanan di Periode Terpilih
        $totalPelayananPeriode = Pelayanan::when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->sum('jumlah_tindakan');

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Ketua Remunerasi berhasil dimuat',
            'data' => [
                'periode' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                    'tanggal_mulai' => $periode->tanggal_mulai,
                    'tanggal_selesai' => $periode->tanggal_selesai,
                ] : null,
                'ringkasan' => [
                    'total_pelayanan_rumah_sakit' => (int) $totalPelayananPeriode,
                    'total_tenaga_medis' => 3,
                ],
                'statistik_pelayanan_tertinggi' => $pelayananTertinggi,
                'statistik_pelayanan_terendah' => $pelayananTerendah,
                'grafik_pelayanan' => $grafikPelayanan,
            ]
        ], 200);
    }

    /**
     * Dashboard Super Admin (Role: super_admin)
     */
    public function superAdminDashboard(Request $request)
    {
        return $this->ketuaDashboard($request);
    }
}