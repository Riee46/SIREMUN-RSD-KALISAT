<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "SIREMUN RSD Kalisat - API Documentation",
    description: "Dokumentasi dan Testing Interaktif API SIREMUN RSD Kalisat"
)]
#[OA\Server(
    url: "http://127.0.0.1:8000",
    description: "Server Lokal Development"
)]
#[OA\SecurityScheme(
    securityScheme: "sanctum",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT",
    description: "Masukkan token Sanctum hasil login (hanya tokennya saja)"
)]
class OpenApiSpec
{
    /**
     * Endpoint: Login
     */
    #[OA\Post(
        path: "/api/auth/login",
        summary: "Login pengguna dan menerbitkan token Sanctum menggunakan NIK",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nik", "password"],
                properties: [
                    new OA\Property(property: "nik", type: "string", example: "3509011508900001"),
                    new OA\Property(property: "password", type: "string", example: "password123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Login berhasil"),
            new OA\Response(response: 401, description: "NIK atau password salah")
        ]
    )]
    public function authLogin()
    {
    }

    /**
     * Endpoint: Profil User
     */
    #[OA\Get(
        path: "/api/auth/profile",
        summary: "Ambil profil akun login & relasi pegawai SIMPEG",
        security: [["sanctum" => []]],
        tags: ["Authentication"],
        responses: [
            new OA\Response(response: 200, description: "Profil berhasil dimuat"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function authProfile()
    {
    }

    /**
     * Endpoint: Update Profil Akun
     */
    #[OA\Put(
        path: "/api/auth/profile",
        summary: "Perbarui data email, nomor WhatsApp, dan ganti password akun",
        security: [["sanctum" => []]],
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "nomor_whatsapp"],
                properties: [
                    new OA\Property(property: "email", type: "string", example: "budi.baru@rsdkalisat.com"),
                    new OA\Property(property: "nomor_whatsapp", type: "string", example: "081234567899"),
                    new OA\Property(property: "password_lama", type: "string", example: "password123"),
                    new OA\Property(property: "password_baru", type: "string", example: "passwordbaru123"),
                    new OA\Property(property: "password_baru_confirmation", type: "string", example: "passwordbaru123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Profil akun berhasil diperbarui"),
            new OA\Response(response: 422, description: "Validasi gagal / password lama salah"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function authUpdateProfile()
    {
    }

    /**
     * Endpoint: Request OTP (Forgot Password via Nomor WhatsApp)
     */
    #[OA\Post(
        path: "/api/auth/forgot-password",
        summary: "Kirim kode OTP untuk pemulihan password via Nomor WhatsApp",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nomor_whatsapp"],
                properties: [
                    new OA\Property(property: "nomor_whatsapp", type: "string", example: "081234567891")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Kode OTP berhasil diterbitkan"),
            new OA\Response(response: 422, description: "Nomor WhatsApp tidak terdaftar")
        ]
    )]
    public function authForgotPassword()
    {
    }

    /**
     * Endpoint: Verify OTP (via Nomor WhatsApp)
     */
    #[OA\Post(
        path: "/api/auth/verify-otp",
        summary: "Validasi kode OTP 6 digit menggunakan Nomor WhatsApp",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nomor_whatsapp", "otp_code"],
                properties: [
                    new OA\Property(property: "nomor_whatsapp", type: "string", example: "081234567891"),
                    new OA\Property(property: "otp_code", type: "string", example: "123456")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "OTP valid, reset_token diterbitkan"),
            new OA\Response(response: 422, description: "OTP salah atau kedaluwarsa")
        ]
    )]
    public function authVerifyOtp()
    {
    }

    /**
     * Endpoint: Reset Password
     */
    #[OA\Post(
        path: "/api/auth/reset-password",
        summary: "Setel password baru menggunakan reset_token",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["reset_token", "password", "password_confirmation"],
                properties: [
                    new OA\Property(property: "reset_token", type: "string", example: "random_string_token"),
                    new OA\Property(property: "password", type: "string", example: "passwordbaru123"),
                    new OA\Property(property: "password_confirmation", type: "string", example: "passwordbaru123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Password berhasil diperbarui"),
            new OA\Response(response: 422, description: "Token tidak valid atau konfirmasi password tidak cocok")
        ]
    )]
    public function authResetPassword()
    {
    }

    /**
     * Endpoint: Logout
     */
    #[OA\Post(
        path: "/api/auth/logout",
        summary: "Logout & mencabut token akses Sanctum",
        security: [["sanctum" => []]],
        tags: ["Authentication"],
        responses: [
            new OA\Response(response: 200, description: "Logout berhasil"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function authLogout()
    {
    }

    /**
     * Endpoint: List Periode
     */
    #[OA\Get(
        path: "/api/periode",
        summary: "Ambil daftar seluruh periode remunerasi untuk dropdown/navigasi bulan",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        responses: [
            new OA\Response(response: 200, description: "Daftar periode berhasil dimuat"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function listPeriode()
    {
    }

    /**
     * Endpoint: Dashboard User
     */
    #[OA\Get(
        path: "/api/user/dashboard",
        summary: "Dashboard Tenaga Medis (Role: user)",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "ID Periode untuk filter data bulan tertentu (misal: 1 untuk Juli, 2 untuk Agustus, 3 untuk September)",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Data dashboard user dimuat"),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function userDashboard()
    {
    }

    /**
     * Endpoint: Dashboard Ketua Remunerasi
     */
    #[OA\Get(
        path: "/api/ketua/dashboard",
        summary: "Dashboard Ketua Remunerasi (Role: ketua_remunerasi)",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "ID Periode untuk filter statistik pelayanan bulan tertentu",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Data dashboard ketua dimuat"),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function ketuaDashboard()
    {
    }

    /**
     * Endpoint: Dashboard Super Admin
     */
    #[OA\Get(
        path: "/api/admin/dashboard",
        summary: "Dashboard Super Admin (Role: super_admin)",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "ID Periode untuk filter statistik monitoring",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Data dashboard admin dimuat"),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function adminDashboard()
    {
    }
}