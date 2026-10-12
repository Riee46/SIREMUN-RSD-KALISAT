<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;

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
    // Auth Routes
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Periode Route (Untuk navigasi bulan)
    Route::get('/periode', [DashboardController::class, 'listPeriode']);

    // Dashboard User / Tenaga Medis
    Route::middleware('role:user')->prefix('user')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'userDashboard']);
    });

    // Dashboard Ketua Remunerasi
    Route::middleware('role:ketua_remunerasi')->prefix('ketua')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'ketuaDashboard']);
    });

    // Dashboard Super Admin
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdminDashboard']);
    });
});