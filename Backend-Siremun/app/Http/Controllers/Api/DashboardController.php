<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Khusus Role: User / Tenaga Medis
    public function userDashboard(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Selamat datang di Dashboard Tenaga Medis',
            'data' => [
                'pegawai' => $request->user()->pegawai,
                'ringkasan_tindakan' => 0,
                'estimasi_remunerasi' => 'Rp 0'
            ]
        ]);
    }

    // Khusus Role: Ketua Remunerasi
    public function ketuaDashboard()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Selamat datang di Dashboard Monitoring Ketua Remunerasi',
            'data' => [
                'pelayanan_tertinggi' => [],
                'pelayanan_terendah' => []
            ]
        ]);
    }

    // Khusus Role: Super Admin
    public function superAdminDashboard()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Selamat datang di Dashboard Super Admin',
            'data' => [
                'status_sistem' => 'Aktif',
                'total_akun' => \App\Models\Akun::count()
            ]
        ]);
    }
}
