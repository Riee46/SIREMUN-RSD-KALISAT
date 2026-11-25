<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PegawaiController;
use App\Http\Controllers\Api\RemunerasiController;
use App\Http\Controllers\Api\RemunerasiImportController;
use App\Http\Controllers\Api\AkunController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\PengirimanRemunerasiController;
use App\Http\Controllers\Api\PeriodeController;

/*
|--------------------------------------------------------------------------
| Public Routes (Autentikasi & Pemulihan Akun)
|--------------------------------------------------------------------------
*/
Route::post('/auth/login', [AuthController::class, 'login'])->name('login');
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

/*
|--------------------------------------------------------------------------
| Protected Routes (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // ----------------------------------------------------------------------
    // Auth Routes
    // ----------------------------------------------------------------------
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // ----------------------------------------------------------------------
    // Periode Route (Untuk navigasi bulan)
    // ----------------------------------------------------------------------
    Route::get('/periode', [DashboardController::class, 'listPeriode']);

    // Riwayat Remunerasi Terverifikasi (Akses: Tenaga Medis, Super Admin, Ketua Remunerasi)
    Route::get('/remunerasi/riwayat-periode', [RemunerasiController::class, 'riwayatPeriodeUnified']);
    Route::get('/remunerasi/riwayat-periode/{id_periode}', [RemunerasiController::class, 'detailRiwayatPeriode']);
    Route::get('/remunerasi/riwayat-saya', [RemunerasiController::class, 'riwayatPeriodeUnified']);

    // Slip Gaji Tenaga Medis (UC26 & UC27 - Akses Semua Role Login)
    Route::get('/remunerasi/slip-gaji/{id_periode}', [LaporanController::class, 'slipGaji']);
    Route::get('/remunerasi/slip-gaji/{id_periode}/download', [LaporanController::class, 'downloadSlipGaji']);

    // ----------------------------------------------------------------------
    // Dashboard Routes (Berdasarkan Role)
    // ----------------------------------------------------------------------
    // User / Tenaga Medis
    Route::middleware('role:user')->prefix('user')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'userDashboard']);
    });

    // Ketua Remunerasi
    Route::middleware('role:ketua_remunerasi')->prefix('ketua')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'ketuaDashboard']);
    });

    // Super Admin
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdminDashboard']);
    });

    // ----------------------------------------------------------------------
    // SPRINT 2: Data Pegawai & Data Remunerasi (Super Admin & Ketua Remunerasi)
    // ----------------------------------------------------------------------
    Route::middleware('role:super_admin,ketua_remunerasi')->group(function () {
        Route::get('/pegawai', [PegawaiController::class, 'index']);
        Route::get('/pegawai/{id_pegawai}', [PegawaiController::class, 'show']);
        Route::get('/pegawai/{id_pegawai}/remunerasi', [PegawaiController::class, 'riwayatRemunerasi']);

        // Data Remunerasi, Status Verifikasi, & Audit Trail Global
        Route::get('/remunerasi', [RemunerasiController::class, 'index']);
        Route::get('/remunerasi/status-verifikasi', [RemunerasiController::class, 'statusVerifikasi']);
        Route::get('/remunerasi/riwayat-perubahan', [RemunerasiController::class, 'riwayatPerubahan']);
        
        // Upload Excel, Preview Import (Gambar 1), & Simpan Input Manual + Hasil Akhir (Gambar 2 & 3)
        Route::post('/remunerasi/import', [RemunerasiImportController::class, 'uploadExcel']);
        Route::get('/remunerasi/import/preview', [RemunerasiImportController::class, 'previewImport']);
        Route::post('/remunerasi/simpan-perhitungan', [RemunerasiImportController::class, 'simpanPerhitunganLengkap']);

        // SPRINT 3: Laporan Remunerasi & Pengiriman WhatsApp (Letakkan sebelum rute dinamis /remunerasi/{id_pegawai})
        Route::get('/laporan/remunerasi', [LaporanController::class, 'index']);
        Route::get('/laporan/remunerasi/export-pdf', [LaporanController::class, 'exportPdf']);
        Route::get('/remunerasi/pengiriman', [PengirimanRemunerasiController::class, 'index']);
        Route::post('/remunerasi/pengiriman/kirim', [PengirimanRemunerasiController::class, 'kirim']);

        // Data Remunerasi & Audit Trail per Pegawai
        Route::get('/remunerasi/{id_pegawai}', [RemunerasiController::class, 'show']);
        Route::get('/remunerasi/{id_pegawai}/riwayat-perubahan', [RemunerasiController::class, 'riwayatPerubahan']);

        // Aksi Super Admin: Hitung, Pengiriman Verifikasi, & Reset/Ubah Nominal
        Route::post('/remunerasi/hitung', [RemunerasiController::class, 'hitung']);
        Route::post('/remunerasi/ajukan', [RemunerasiController::class, 'ajukanVerifikasi']);
        Route::post('/remunerasi/kirim-semua', [RemunerasiController::class, 'kirimSemuaVerifikasi']);
        Route::post('/remunerasi/{id_pegawai}/ajukan', [RemunerasiController::class, 'ajukanVerifikasi']);
        Route::put('/remunerasi/{id_pegawai}/reset', [RemunerasiController::class, 'resetPerhitungan']);
        Route::put('/remunerasi/{id_pegawai}/penyesuaian', [RemunerasiController::class, 'resetPerhitungan']);

        // Aksi Verifikasi & Evaluasi (Ketua Remunerasi)
        Route::post('/remunerasi/verifikasi-semua', [RemunerasiController::class, 'verifikasiSemua']);
        Route::post('/remunerasi/{id_pegawai}/verifikasi', [RemunerasiController::class, 'verifikasi']);
        Route::post('/remunerasi/{id_pegawai}/tolak', [RemunerasiController::class, 'tolakVerifikasi']);
    });

    // ----------------------------------------------------------------------
    // MANAJEMEN AKUN, PERIODE, & MASTER PEGAWAI (Khusus Super Admin)
    // ----------------------------------------------------------------------
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/akun', [AkunController::class, 'index']);
        Route::post('/akun', [AkunController::class, 'store']);
        Route::get('/akun/{id_akun}', [AkunController::class, 'show']);
        Route::put('/akun/{id_akun}', [AkunController::class, 'update']);
        Route::delete('/akun/{id_akun}', [AkunController::class, 'destroy']);

        // Manajemen Periode Remunerasi
        Route::post('/periode', [PeriodeController::class, 'store']);
        Route::put('/periode/{id_periode}', [PeriodeController::class, 'update']);
        Route::delete('/periode/{id_periode}', [PeriodeController::class, 'destroy']);

        // Manajemen Master Data Pegawai
        Route::post('/pegawai', [PegawaiController::class, 'store']);
        Route::put('/pegawai/{id_pegawai}', [PegawaiController::class, 'update']);
        Route::delete('/pegawai/{id_pegawai}', [PegawaiController::class, 'destroy']);
    });
});