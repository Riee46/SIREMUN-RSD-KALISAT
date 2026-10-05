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
        summary: "Login pengguna dan menerbitkan token Sanctum",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nip", "password"],
                properties: [
                    new OA\Property(property: "nip", type: "string", example: "199001012022031001"),
                    new OA\Property(property: "password", type: "string", example: "password123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Login berhasil"),
            new OA\Response(response: 401, description: "NIP atau password salah")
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
     * Endpoint: Dashboard User
     */
    #[OA\Get(
        path: "/api/user/dashboard",
        summary: "Dashboard Tenaga Medis (Role: user)",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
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
        responses: [
            new OA\Response(response: 200, description: "Data dashboard admin dimuat"),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function adminDashboard()
    {
    }
}