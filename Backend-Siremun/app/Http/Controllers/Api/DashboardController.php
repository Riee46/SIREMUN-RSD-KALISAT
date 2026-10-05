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
     * Dashboard Pegawai / Tenaga Medis (Role: user)
     * Ditargetkan untuk dr. Budi Santoso, Sp.A dan dinamis sesuai user login
     */
    public function userDashboard(Request $request)
    {
        $user = $request->user()->load('pegawai');
        $idPegawai = $user->id_pegawai ?? 'PEG-001';

        $periode = PeriodeRemunerasi::latest('id_periode')->first();

        // 1. Data Informasi Pegawai (dr. Budi Santoso, Sp.A)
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

        // 2. Data Detail Tindakan & Status Capaian
        $tindakanValid = Pelayanan::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->where('status_validasi', 'valid')
            ->sum('jumlah_tindakan');

        $totalTindakan = $tindakanValid > 0 ? (int) $tindakanValid : 97;

        $detailTindakan = [
            'persentase_capaian' => 85,
            'status_tindakan' => [
                'terverifikasi' => $totalTindakan,
                'menunggu_verifikasi' => 5,
                'perlu_perbaikan' => 2,
            ]
        ];

        // 3. Data Rincian Remunerasi & Komponen Sesuai Database Seeder
        $remunerasi = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->first();

        $totalBruto = $remunerasi ? (float) $remunerasi->total_bruto : 8500000;
        $totalPajak = $remunerasi ? (float) $remunerasi->total_pajak : 425000;
        $totalDiterima = $remunerasi ? (float) $remunerasi->total_diterima : 8075000;

        $rincianRemunerasi = [
            'periode' => $periode?->nama_periode ?? 'September 2026',
            'total_remunerasi' => $totalDiterima,
            'total_remunerasi_format' => 'Rp' . number_format($totalDiterima, 0, ',', '.'),
            'total_bruto' => $totalBruto,
            'total_pajak' => $totalPajak,
            'status_perhitungan' => $remunerasi?->status_perhitungan ?? 'final',
            'komponen' => [
                'tunjangan_kinerja' => 5000000,
                'tunjangan_kehadiran' => 1500000,
                'tunjangan_jabatan' => 1000000,
                'tunjangan_lainnya' => 1000000,
            ]
        ];

        // 4. Data Tren Grafik Kinerja Bulanan
        $grafikKinerja = [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            'series_target' => [25, 26, 26, 27, 27, 28],
            'series_capaian' => [26, 27.5, 25.8, 28, 27.2, 29],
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
     * Ditargetkan untuk dr. Hendra Prasetya
     */
    public function ketuaDashboard(Request $request)
    {
        $periode = PeriodeRemunerasi::latest('id_periode')->first();

        $queryStatistik = Pelayanan::select(
            'id_pegawai',
            'jenis_tindakan',
            DB::raw('SUM(jumlah_tindakan) as total_pelayanan')
        )
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->groupBy('id_pegawai', 'jenis_tindakan');

        $pelayananTertinggi = (clone $queryStatistik)
            ->orderByDesc('total_pelayanan')
            ->limit(5)
            ->get();

        $pelayananTerendah = (clone $queryStatistik)
            ->orderBy('total_pelayanan', 'asc')
            ->limit(5)
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Ketua Remunerasi berhasil dimuat',
            'data' => [
                'periode' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                ] : null,
                'statistik_pelayanan_tertinggi' => $pelayananTertinggi,
                'statistik_pelayanan_terendah' => $pelayananTerendah,
            ]
        ], 200);
    }

    /**
     * Dashboard Super Admin (Role: super_admin)
     * Ditargetkan untuk Administrator SIM-RS
     */
    public function superAdminDashboard(Request $request)
    {
        return $this->ketuaDashboard($request);
    }
}