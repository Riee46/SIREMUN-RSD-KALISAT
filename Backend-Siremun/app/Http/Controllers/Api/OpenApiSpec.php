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
        summary: "Dashboard Tenaga Medis (Role: user) beserta status & rincian remunerasi terverifikasi",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "ID Periode (opsional, default: periode terbaru/aktif)",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Data dashboard user dimuat beserta sudah_terverifikasi dan rincian_remunerasi (bernilai objek detail jika terverifikasi, atau null jika belum terverifikasi)",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "success"),
                        new OA\Property(property: "message", type: "string", example: "Data Dashboard Tenaga Medis berhasil dimuat"),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "pegawai", type: "object"),
                                new OA\Property(property: "periode_terpilih", type: "object", nullable: true),
                                new OA\Property(property: "detail_tindakan", type: "object"),
                                new OA\Property(property: "sudah_terverifikasi", type: "boolean", example: true),
                                new OA\Property(property: "status_perhitungan", type: "string", example: "terverifikasi"),
                                new OA\Property(property: "pesan_status", type: "string", example: "Data remunerasi periode September 2026 telah terverifikasi."),
                                new OA\Property(property: "rincian_remunerasi", type: "object", nullable: true)
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function userDashboard()
    {
    }

    /**
     * Endpoint: Detail Remunerasi Terverifikasi pada Dashboard User
     */
    #[OA\Get(
        path: "/api/user/dashboard/rincian-remunerasi",
        summary: "Melihat detail rincian remunerasi terverifikasi pada Dashboard Tenaga Medis",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "ID Periode (opsional, default: periode terbaru/aktif)",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Detail rincian remunerasi terverifikasi berhasil dimuat (mengembalikan rincian_remunerasi: null dan sudah_terverifikasi: false jika periode belum diverifikasi)",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "success"),
                        new OA\Property(property: "sudah_terverifikasi", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Data remunerasi periode September 2026 telah terverifikasi."),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "sudah_terverifikasi", type: "boolean", example: true),
                                new OA\Property(property: "status_perhitungan", type: "string", example: "terverifikasi"),
                                new OA\Property(property: "pesan_status", type: "string", example: "Data remunerasi periode September 2026 telah terverifikasi."),
                                new OA\Property(property: "periode", type: "object"),
                                new OA\Property(property: "rincian_remunerasi", type: "object", nullable: true),
                                new OA\Property(property: "header", type: "object", nullable: true),
                                new OA\Property(property: "identitas_dokter", type: "object", nullable: true),
                                new OA\Property(property: "data_excel", type: "object", nullable: true),
                                new OA\Property(property: "tambahan_manual", type: "object", nullable: true),
                                new OA\Property(property: "pengurangan", type: "object", nullable: true),
                                new OA\Property(property: "hasil_akhir", type: "object", nullable: true)
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Data periode remunerasi tidak ditemukan"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function userDashboardRincianRemunerasi()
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

    /**
     * Endpoint: Daftar Pegawai
     */
    #[OA\Get(
        path: "/api/pegawai",
        summary: "Mendapatkan daftar data pegawai SIMPEG (dengan filter & search)",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        parameters: [
            new OA\Parameter(
                name: "search",
                in: "query",
                required: false,
                description: "Cari nama pegawai, NIP, atau NIK",
                schema: new OA\Schema(type: "string", example: "Budi")
            ),
            new OA\Parameter(
                name: "unit_kerja",
                in: "query",
                required: false,
                description: "Filter unit kerja (misal: Poli Anak)",
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                required: false,
                description: "Jumlah data per halaman (default 10) atau 'all'",
                schema: new OA\Schema(type: "string", example: "10")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Daftar pegawai berhasil dimuat"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function pegawaiIndex()
    {
    }

    /**
     * Endpoint: Detail Pegawai
     */
    #[OA\Get(
        path: "/api/pegawai/{id_pegawai}",
        summary: "Mendapatkan detail data kepegawaian SIMPEG dan akun",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        parameters: [
            new OA\Parameter(
                name: "id_pegawai",
                in: "path",
                required: true,
                description: "ID Pegawai (contoh: PEG-001) atau NIP atau NIK",
                schema: new OA\Schema(type: "string", example: "PEG-001")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Detail pegawai ditemukan"),
            new OA\Response(response: 404, description: "Pegawai tidak ditemukan"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function pegawaiShow()
    {
    }

    /**
     * Endpoint: Riwayat Remunerasi Pegawai
     */
    #[OA\Get(
        path: "/api/pegawai/{id_pegawai}/remunerasi",
        summary: "Melihat riwayat remunerasi pegawai berdasarkan periode (Sprint 2 Poin 2.1.3)",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        parameters: [
            new OA\Parameter(
                name: "id_pegawai",
                in: "path",
                required: true,
                description: "ID Pegawai, NIP, atau NIK",
                schema: new OA\Schema(type: "string", example: "PEG-001")
            ),
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "Filter periode tertentu (opsional)",
                schema: new OA\Schema(type: "integer", example: 1)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Riwayat remunerasi ditemukan"),
            new OA\Response(response: 404, description: "Riwayat remunerasi tidak tersedia pada periode ini"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function pegawaiRiwayatRemunerasi()
    {
    }

    /**
     * Endpoint: Daftar Data Remunerasi
     */
    #[OA\Get(
        path: "/api/remunerasi",
        summary: "Mendapatkan daftar tenaga medis beserta hasil perhitungan remunerasi",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "Filter periode remunerasi (misal: 1, 2, 3)",
                schema: new OA\Schema(type: "integer", example: 3)
            ),
            new OA\Parameter(
                name: "status_verifikasi",
                in: "query",
                required: false,
                description: "Filter status: belum_diajukan, menunggu_verifikasi, final",
                schema: new OA\Schema(type: "string", example: "final")
            ),
            new OA\Parameter(
                name: "search",
                in: "query",
                required: false,
                description: "Cari nama tenaga medis atau NIP",
                schema: new OA\Schema(type: "string", example: "Budi")
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                required: false,
                description: "Jumlah baris data per halaman (default: 10)",
                schema: new OA\Schema(type: "integer", example: 10)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Daftar data remunerasi berhasil dimuat"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Akses ditolak")
        ]
    )]
    public function remunerasiIndex()
    {
    }

    /**
     * Endpoint: Melihat Status Verifikasi Remunerasi
     */
    #[OA\Get(
        path: "/api/remunerasi/status-verifikasi",
        summary: "Melihat rekapitulasi status verifikasi remunerasi (Sprint 2 Poin 2.2.5 & 2.3.3)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "Filter ID Periode (opsional, default: periode aktif terbaru)",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Data status verifikasi berhasil dimuat"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function remunerasiStatusVerifikasi() {}

    /**
     * Endpoint: Riwayat Perubahan Remunerasi (Audit Trail Global)
     */
    #[OA\Get(
        path: "/api/remunerasi/riwayat-perubahan",
        summary: "Melihat seluruh audit log perubahan remunerasi per periode (Sprint 2 Poin 2.2.7 & 2.3.2)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "Filter periode (opsional)",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Seluruh riwayat audit berhasil dimuat")
        ]
    )]
    public function remunerasiRiwayatPerubahanGlobal() {}

    /**
     * Endpoint: Riwayat Perubahan Remunerasi per Pegawai
     */
    #[OA\Get(
        path: "/api/remunerasi/{id_pegawai}/riwayat-perubahan",
        summary: "Melihat riwayat audit penyesuaian nominal remunerasi untuk 1 tenaga medis",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_pegawai",
                in: "path",
                required: true,
                description: "ID Pegawai (contoh: PEG-001)",
                schema: new OA\Schema(type: "string", example: "PEG-001")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Riwayat audit pegawai berhasil dimuat")
        ]
    )]
    public function remunerasiRiwayatPerubahanPegawai() {}

    /**
     * Endpoint: Detail Hasil Perhitungan Remunerasi
     */
    #[OA\Get(
        path: "/api/remunerasi/{id_pegawai}",
        summary: "Mendapatkan detail hasil perhitungan remunerasi satu tenaga medis",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_pegawai",
                in: "path",
                required: true,
                description: "ID Pegawai (contoh: PEG-001) atau NIP",
                schema: new OA\Schema(type: "string", example: "PEG-001")
            ),
            new OA\Parameter(
                name: "id_periode",
                in: "query",
                required: false,
                description: "Filter periode (opsional)",
                schema: new OA\Schema(type: "integer", example: 3)
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Detail remunerasi berhasil dimuat"),
            new OA\Response(response: 404, description: "Hasil perhitungan belum tersedia"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function remunerasiShow()
    {
    }

    /**
     * Endpoint: Update Komponen Remunerasi Tenaga Medis
     */
    #[OA\Put(
        path: "/api/remunerasi/{id_pegawai}",
        summary: "Memperbarui rincian komponen manual remunerasi satu tenaga medis & menghitung ulang total akhir",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_pegawai",
                in: "path",
                required: true,
                description: "ID Pegawai (contoh: PEG-001), NIP, atau NIK",
                schema: new OA\Schema(type: "string", example: "PEG-001")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", nullable: true, example: 3),
                    new OA\Property(property: "igd", type: "number", nullable: true, example: 1400000),
                    new OA\Property(property: "anestesi", type: "number", nullable: true, example: 600000),
                    new OA\Property(property: "eracs", type: "number", nullable: true, example: 200000),
                    new OA\Property(property: "radiologi_xray", type: "number", nullable: true, example: 80000),
                    new OA\Property(property: "radiologi_usg", type: "number", nullable: true, example: 250000),
                    new OA\Property(property: "patologi_klinik", type: "number", nullable: true, example: 40000),
                    new OA\Property(property: "ekokardiografi", type: "number", nullable: true, example: 225000),
                    new OA\Property(property: "operasi_mata", type: "number", nullable: true, example: 0),
                    new OA\Property(property: "jasa_kepantasan", type: "number", nullable: true, example: 0),
                    new OA\Property(
                        property: "penyesuaian_remunerasi",
                        type: "object",
                        nullable: true,
                        properties: [
                            new OA\Property(property: "nominal", type: "number", example: 0),
                            new OA\Property(property: "alasan", type: "string", example: "Koreksi jaga malam")
                        ]
                    ),
                    new OA\Property(property: "pengurangan_jasa_pelayanan", type: "number", nullable: true, example: 0),
                    new OA\Property(property: "catatan_perubahan", type: "string", nullable: true, example: "Pembaruan komponen jaga IGD dan radiologi")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Rincian komponen remunerasi berhasil diperbarui dan tersinkronisasi"),
            new OA\Response(response: 404, description: "Pegawai atau periode tidak ditemukan"),
            new OA\Response(response: 422, description: "Validasi input gagal")
        ]
    )]
    public function remunerasiUpdateKomponen()
    {
    }

    /**
     * Endpoint: Hitung Remunerasi Otomatis
     */
    #[OA\Post(
        path: "/api/remunerasi/hitung",
        summary: "Kalkulasi otomatis remunerasi per periode berdasarkan tindakan medis (Sprint 2 Poin 2.2.2)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Perhitungan berhasil dijalankan"),
            new OA\Response(response: 422, description: "Data tidak valid / tidak ada tindakan")
        ]
    )]
    public function remunerasiHitung()
    {
    }

    /**
     * Endpoint: Kirim Semua Hasil Perhitungan (Bulk Send)
     */
    #[OA\Post(
        path: "/api/remunerasi/kirim-semua",
        summary: "Mengirim seluruh hasil perhitungan periode terpilih ke Ketua Remunerasi (Sprint 2 Poin 2.2.4)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Seluruh hasil perhitungan berhasil dikirim"),
            new OA\Response(response: 422, description: "Tidak ada data yang perlu dikirim")
        ]
    )]
    public function remunerasiKirimSemua() {}

    /**
     * Endpoint: Reset / Ubah Perhitungan Remunerasi
     */
    #[OA\Put(
        path: "/api/remunerasi/{id_pegawai}/reset",
        summary: "Mereset (nilai 0) atau mengubah nominal akhir remunerasi per pegawai & mencatat audit trail (Sprint 2 Poin 2.2.7)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode", "total_diterima_baru", "alasan_perubahan"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "total_diterima_baru", type: "number", example: 0, description: "Isi 0 untuk reset total, atau nominal baru hasil koreksi"),
                    new OA\Property(property: "alasan_perubahan", type: "string", example: "Reset nominal sesuai instruksi pimpinan rapat tanggal 25")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Perhitungan berhasil direset/disesuaikan"),
            new OA\Response(response: 404, description: "Data remunerasi tidak ditemukan")
        ]
    )]
    public function remunerasiReset() {}

    /**
     * Endpoint: Penyesuaian Remunerasi Manual (Audit Log)
     */
    #[OA\Put(
        path: "/api/remunerasi/{id_pegawai}/penyesuaian",
        summary: "Menyesuaikan nominal akhir remunerasi per pegawai & mencatat audit log (Sprint 2 Poin 2.2.7)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode", "total_diterima_baru", "alasan_perubahan"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "total_diterima_baru", type: "number", example: 8500000),
                    new OA\Property(property: "alasan_perubahan", type: "string", example: "Penyesuaian koreksi visite oleh pimpinan")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Penyesuaian berhasil disimpan"),
            new OA\Response(response: 404, description: "Data remunerasi tidak ditemukan")
        ]
    )]
    public function remunerasiPenyesuaian()
    {
    }

    /**
     * Endpoint: Ajukan Verifikasi (Tunggal & Massal)
     */
    #[OA\Post(
        path: "/api/remunerasi/ajukan",
        summary: "Mengajukan verifikasi remunerasi untuk satu, banyak, atau semua dokter (Sprint 2 Poin 2.2.4)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "id_pegawai", type: "string", example: "PEG-001"),
                    new OA\Property(property: "id_pegawai_list", type: "array", items: new OA\Items(type: "string"), example: ["PEG-001", "PEG-002"]),
                    new OA\Property(property: "ids", type: "array", items: new OA\Items(type: "string"), example: ["PEG-001", "PEG-002"])
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Berhasil diajukan ke Ketua Remunerasi"),
            new OA\Response(response: 404, description: "Periode remunerasi tidak ditemukan")
        ]
    )]
    public function remunerasiAjukanMassal()
    {
    }

    /**
     * Endpoint: Ajukan Verifikasi
     */
    #[OA\Post(
        path: "/api/remunerasi/{id_pegawai}/ajukan",
        summary: "Mengajukan hasil perhitungan remunerasi ke Ketua Remunerasi (Sprint 2 Poin 2.2.4)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-001")),
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3))
        ],
        responses: [
            new OA\Response(response: 200, description: "Berhasil diajukan ke Ketua Remunerasi")
        ]
    )]
    public function remunerasiAjukan()
    {
    }

    /**
     * Endpoint: Verifikasi / Setujui Remunerasi
     */
    #[OA\Post(
        path: "/api/remunerasi/{id_pegawai}/verifikasi",
        summary: "Menyetujui hasil akhir remunerasi menjadi terverifikasi (Sprint 2 Poin 2.3.4)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-001")),
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3))
        ],
        responses: [
            new OA\Response(response: 200, description: "Remunerasi berhasil disetujui")
        ]
    )]
    public function remunerasiVerifikasi()
    {
    }

    /**
     * Endpoint: Verifikasi Semua Remunerasi Sekaligus (Bulk Verify)
     */
    #[OA\Post(
        path: "/api/remunerasi/verifikasi-semua",
        summary: "Menyetujui seluruh hasil remunerasi yang menunggu verifikasi dalam 1 periode (Ketua Remunerasi)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "catatan", type: "string", example: "Disetujui untuk pencairan remunerasi September")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Seluruh remunerasi berhasil diverifikasi"),
            new OA\Response(response: 422, description: "Tidak ada data yang menunggu verifikasi")
        ]
    )]
    public function remunerasiVerifikasiSemua() {}

    /**
     * Endpoint: Tolak / Minta Revisi Remunerasi
     */
    #[OA\Post(
        path: "/api/remunerasi/{id_pegawai}/tolak",
        summary: "Mengembalikan pengajuan remunerasi ke Super Admin disertai catatan revisi (Ketua Remunerasi)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode", "catatan_revisi"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "catatan_revisi", type: "string", example: "Mohon dicek kembali tindakan operasi tanggal 14")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Pengajuan berhasil dikembalikan ke Super Admin"),
            new OA\Response(response: 422, description: "Catatan revisi tidak diisi")
        ]
    )]
    public function remunerasiTolak() {}

    /**
     * Endpoint: Upload File Excel Remunerasi
     */
    #[OA\Post(
        path: "/api/remunerasi/import",
        summary: "Upload dan baca file Excel pelayanan medis (RJ Umum, RI Umum, RJ BPJS, RI BPJS, Raber, Raber ICU, OK)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "multipart/form-data",
                schema: new OA\Schema(
                    required: ["id_periode", "files[]"],
                    properties: [
                        new OA\Property(property: "id_periode", type: "integer", example: 3),
                        new OA\Property(
                            property: "files[]",
                            type: "array",
                            items: new OA\Items(type: "string", format: "binary")
                        )
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "File Excel berhasil diimport dan diproses"),
            new OA\Response(response: 422, description: "Validasi file gagal")
        ]
    )]
    public function remunerasiImportExcel() {}

    /**
     * Endpoint: Preview Data Hasil Import Excel
     */
    #[OA\Get(
        path: "/api/remunerasi/import/preview",
        summary: "Menampilkan ringkasan file dan tabel data dokter hasil pembacaan Excel (Step 2 Wizard)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3))
        ],
        responses: [
            new OA\Response(response: 200, description: "Data preview import berhasil dimuat")
        ]
    )]
    public function remunerasiPreviewImport() {}

    /**
     * Endpoint: Simpan Input Manual & Hitung Final Remunerasi
     */
    #[OA\Post(
        path: "/api/remunerasi/simpan-perhitungan",
        summary: "Menyimpan input manual (IGD, Anestesi, ERACS, Radiologi, Lab, Eko, Mata) + Excel ke tabel perhitungan (Step 3-5 Wizard)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode", "items"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "ajukan_langsung", type: "boolean", example: true),
                    new OA\Property(
                        property: "items",
                        type: "array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id_pegawai", type: "string", example: "PEG-001"),
                                new OA\Property(property: "igd_shift", type: "integer", example: 4),
                                new OA\Property(property: "igd_ada_internsip", type: "boolean", example: true),
                                new OA\Property(property: "eracs_tindakan", type: "integer", example: 2),
                                new OA\Property(property: "xray_pasien", type: "integer", example: 10),
                                new OA\Property(property: "usg_pasien", type: "integer", example: 5),
                                new OA\Property(property: "patologi_tindakan", type: "integer", example: 20),
                                new OA\Property(property: "eko_pasien", type: "integer", example: 3),
                                new OA\Property(property: "operasi_mata_tindakan", type: "integer", example: 0),
                                new OA\Property(property: "nominal_penyesuaian", type: "number", example: 0),
                                new OA\Property(property: "alasan_penyesuaian", type: "string", example: "")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Hasil perhitungan tersimpan dan muncul di Ketua Remunerasi")
        ]
    )]
    public function remunerasiSimpanPerhitungan() {}

    /**
     * Endpoint: Daftar Riwayat Periode Terverifikasi (Grouped by Tahun)
     */
    #[OA\Get(
        path: "/api/remunerasi/riwayat-periode",
        summary: "Menampilkan daftar periode yang sudah terverifikasi dikelompokkan per tahun (3 Aktor)",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(
                name: "id_pegawai",
                in: "query",
                required: false,
                description: "Wajib diisi jika login sebagai Super Admin atau Ketua Remunerasi; otomatis terisi jika login sebagai Tenaga Medis",
                schema: new OA\Schema(type: "string", example: "PEG-001")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Daftar riwayat periode terverifikasi berhasil dimuat"),
            new OA\Response(response: 422, description: "Parameter id_pegawai belum disertakan oleh Admin/Ketua")
        ]
    )]
    public function remunerasiRiwayatPeriodeList() {}

    /**
     * Endpoint: Rincian Komponen Riwayat Remunerasi per Periode
     */
    #[OA\Get(
        path: "/api/remunerasi/riwayat-periode/{id_periode}",
        summary: "Menampilkan rincian lengkap komponen Excel, input manual, pengurangan, dan total diterima untuk periode terverifikasi",
        security: [["sanctum" => []]],
        tags: ["Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "id_pegawai", in: "query", required: false, schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Rincian komponen remunerasi berhasil dimuat"),
            new OA\Response(response: 404, description: "Data tidak ditemukan atau belum berstatus terverifikasi")
        ]
    )]
    public function remunerasiDetailRiwayatPeriode() {}

    /**
     * Endpoint: Daftar Akun Pengguna
     */
    #[OA\Get(
        path: "/api/akun",
        summary: "Menampilkan daftar seluruh akun pengguna (Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Akun"],
        parameters: [
            new OA\Parameter(name: "role", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["super_admin", "ketua_remunerasi", "user"])),
            new OA\Parameter(name: "search", in: "query", required: false, schema: new OA\Schema(type: "string", example: "3509"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Daftar akun berhasil dimuat"),
            new OA\Response(response: 403, description: "Akses ditolak selain Super Admin")
        ]
    )]
    public function akunIndex() {}

    /**
     * Endpoint: Tambah Akun Pengguna Baru
     */
    #[OA\Post(
        path: "/api/akun",
        summary: "Membuat akun pengguna baru (Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Akun"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nama", "nik", "profesi", "email", "password", "role"],
                properties: [
                    new OA\Property(property: "nama", type: "string", example: "dr. Ahmad Fauzi, Sp.PD"),
                    new OA\Property(property: "nik", type: "string", example: "3509211205950006"),
                    new OA\Property(property: "nip", type: "string", nullable: true, example: "198501152010011001"),
                    new OA\Property(property: "profesi", type: "string", example: "Dokter Spesialis Penyakit Dalam"),
                    new OA\Property(property: "email", type: "string", example: "ahmad.fauzi@rsdkalisat.go.id"),
                    new OA\Property(property: "password", type: "string", example: "Password123"),
                    new OA\Property(property: "konfirmasi_password", type: "string", example: "Password123"),
                    new OA\Property(property: "role", type: "string", example: "user"),
                    new OA\Property(property: "id_pegawai", type: "string", example: "PEG-006"),
                    new OA\Property(property: "nomor_whatsapp", type: "string", example: "081234567890")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Akun berhasil dibuat"),
            new OA\Response(response: 422, description: "Validasi gagal")
        ]
    )]
    public function akunStore() {}

    /**
     * Endpoint: Detail Akun Pengguna
     */
    #[OA\Get(
        path: "/api/akun/{id_akun}",
        summary: "Menampilkan detail satu akun pengguna (Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Akun"],
        parameters: [
            new OA\Parameter(name: "id_akun", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 1))
        ],
        responses: [
            new OA\Response(response: 200, description: "Detail akun berhasil dimuat"),
            new OA\Response(response: 404, description: "Akun tidak ditemukan")
        ]
    )]
    public function akunShow() {}

    /**
     * Endpoint: Perbarui Akun Pengguna
     */
    #[OA\Put(
        path: "/api/akun/{id_akun}",
        summary: "Memperbarui data NIK, profesi, role, penautan pegawai, atau password akun (Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Akun"],
        parameters: [
            new OA\Parameter(name: "id_akun", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 1))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["password_lama"],
                properties: [
                    new OA\Property(property: "nama", type: "string", example: "dr. Ahmad Fauzi, Sp.PD"),
                    new OA\Property(property: "nik", type: "string", example: "3509211205950006"),
                    new OA\Property(property: "nip", type: "string", nullable: true, example: "198501152010011001"),
                    new OA\Property(property: "profesi", type: "string", example: "Dokter Spesialis Penyakit Dalam"),
                    new OA\Property(property: "email", type: "string", example: "ahmad.fauzi@rsdkalisat.go.id"),
                    new OA\Property(property: "role", type: "string", example: "ketua_remunerasi"),
                    new OA\Property(property: "id_pegawai", type: "string", example: "PEG-002"),
                    new OA\Property(property: "password_lama", type: "string", example: "PasswordLama123"),
                    new OA\Property(property: "password_baru", type: "string", example: "PasswordBaru123"),
                    new OA\Property(property: "konfirmasi_password", type: "string", example: "PasswordBaru123"),
                    new OA\Property(property: "nomor_whatsapp", type: "string", example: "081234567890")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Data akun berhasil diperbarui"),
            new OA\Response(response: 422, description: "Validasi gagal")
        ]
    )]
    public function akunUpdate() {}

    /**
     * Endpoint: Hapus Akun Pengguna
     */
    #[OA\Delete(
        path: "/api/akun/{id_akun}",
        summary: "Menghapus akun pengguna (Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Akun"],
        parameters: [
            new OA\Parameter(name: "id_akun", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 5))
        ],
        responses: [
            new OA\Response(response: 200, description: "Akun berhasil dihapus"),
            new OA\Response(response: 422, description: "Tidak dapat menghapus akun sendiri")
        ]
    )]
    public function akunDestroy() {}

    /**
     * ======================================================================
     * SPRINT 3: LAPORAN REMUNERASI, SLIP GAJI, PENGIRIMAN WA, PERIODE, PEGAWAI
     * ======================================================================
     */

    #[OA\Get(
        path: "/api/laporan/remunerasi",
        summary: "Menampilkan ringkasan & rincian 19 kolom laporan remunerasi terverifikasi",
        security: [["sanctum" => []]],
        tags: ["Laporan & Slip Gaji"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "tahun", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 2026)),
            new OA\Parameter(name: "bulan", in: "query", required: false, schema: new OA\Schema(type: "string", example: "09")),
            new OA\Parameter(name: "rentang", in: "query", required: false, description: "Contoh: 01-06 (rentang bulan), 3_bulan, atau YYYY-MM-DD,YYYY-MM-DD", schema: new OA\Schema(type: "string", example: "01-09")),
            new OA\Parameter(name: "profesi", in: "query", required: false, schema: new OA\Schema(type: "string", example: "Dokter Spesialis")),
            new OA\Parameter(name: "search", in: "query", required: false, schema: new OA\Schema(type: "string", example: "Budi"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Laporan remunerasi berhasil dimuat (atau pesan 'Data Remunerasi Tidak Ditemukan!' jika kosong)")
        ]
    )]
    public function laporanRemunerasi() {}

    #[OA\Get(
        path: "/api/laporan/remunerasi/export-pdf",
        summary: "Mengunduh laporan resmi RSD Kalisat format A4 Landscape (seluruh 19 kolom UI + Grand Total per kolom)",
        security: [["sanctum" => []]],
        tags: ["Laporan & Slip Gaji"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "tahun", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 2026)),
            new OA\Parameter(name: "bulan", in: "query", required: false, schema: new OA\Schema(type: "string", example: "09")),
            new OA\Parameter(name: "rentang", in: "query", required: false, schema: new OA\Schema(type: "string", example: "01-09")),
            new OA\Parameter(name: "profesi", in: "query", required: false, schema: new OA\Schema(type: "string", example: "Dokter Spesialis")),
            new OA\Parameter(name: "search", in: "query", required: false, schema: new OA\Schema(type: "string", example: "Budi")),
            new OA\Parameter(name: "password", in: "query", required: false, schema: new OA\Schema(type: "string", example: "SIREMUN2026"))
        ],
        responses: [
            new OA\Response(response: 200, description: "File PDF A4 Landscape terproteksi password (header X-PDF-Password)")
        ]
    )]
    public function laporanExportPdf() {}

    #[OA\Get(
        path: "/api/remunerasi/slip-gaji/{id_periode}",
        summary: "Menampilkan rincian slip gaji terverifikasi untuk periode tertentu (UC26)",
        security: [["sanctum" => []]],
        tags: ["Laporan & Slip Gaji"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "id_pegawai", in: "query", required: false, description: "Opsional untuk Super Admin / Ketua Remunerasi", schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Data slip gaji berhasil dimuat"),
            new OA\Response(response: 404, description: "Slip gaji tidak ditemukan atau belum terverifikasi")
        ]
    )]
    public function slipGaji() {}

    #[OA\Get(
        path: "/api/remunerasi/slip-gaji/{id_periode}/download",
        summary: "Mengunduh slip gaji PDF terproteksi password NIK pegawai (UC27)",
        security: [["sanctum" => []]],
        tags: ["Laporan & Slip Gaji"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "id_pegawai", in: "query", required: false, schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        responses: [
            new OA\Response(response: 200, description: "File PDF slip gaji terproteksi password")
        ]
    )]
    public function slipGajiDownload() {}

    #[OA\Get(
        path: "/api/remunerasi/pengiriman",
        summary: "Menampilkan daftar status pengiriman hasil remunerasi via WhatsApp",
        security: [["sanctum" => []]],
        tags: ["Pengiriman Remunerasi"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "status_pengiriman", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["belum_dikirim", "terkirim", "gagal"]))
        ],
        responses: [
            new OA\Response(response: 200, description: "Daftar pengiriman berhasil dimuat")
        ]
    )]
    public function pengirimanIndex() {}

    #[OA\Post(
        path: "/api/remunerasi/pengiriman/kirim",
        summary: "Mengirimkan rincian remunerasi & tautan slip gaji via WhatsApp",
        security: [["sanctum" => []]],
        tags: ["Pengiriman Remunerasi"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id_periode"],
                properties: [
                    new OA\Property(property: "id_periode", type: "integer", example: 3),
                    new OA\Property(property: "kirim_semua", type: "boolean", example: true),
                    new OA\Property(property: "id_pegawai_list", type: "array", items: new OA\Items(type: "string"), example: ["PEG-001", "PEG-002"])
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Pengiriman selesai diproses"),
            new OA\Response(response: 404, description: "Tidak ada data terverifikasi untuk dikirim")
        ]
    )]
    public function pengirimanKirim() {}

    #[OA\Post(
        path: "/api/periode",
        summary: "Membuat periode remunerasi baru (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Periode"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nama_periode", "tanggal_mulai", "tanggal_selesai"],
                properties: [
                    new OA\Property(property: "nama_periode", type: "string", example: "Oktober 2026"),
                    new OA\Property(property: "tanggal_mulai", type: "string", format: "date", example: "2026-10-01"),
                    new OA\Property(property: "tanggal_selesai", type: "string", format: "date", example: "2026-10-31"),
                    new OA\Property(property: "status", type: "string", enum: ["aktif", "selesai"], example: "aktif")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Periode berhasil dibuat"),
            new OA\Response(response: 422, description: "Validasi gagal")
        ]
    )]
    public function periodeStore() {}

    #[OA\Put(
        path: "/api/periode/{id_periode}",
        summary: "Memperbarui data atau status periode remunerasi (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Periode"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 3))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "nama_periode", type: "string", example: "Oktober 2026"),
                    new OA\Property(property: "tanggal_mulai", type: "string", format: "date", example: "2026-10-01"),
                    new OA\Property(property: "tanggal_selesai", type: "string", format: "date", example: "2026-10-31"),
                    new OA\Property(property: "status", type: "string", enum: ["aktif", "selesai"], example: "selesai")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Periode berhasil diperbarui"),
            new OA\Response(response: 404, description: "Periode tidak ditemukan")
        ]
    )]
    public function periodeUpdate() {}

    #[OA\Delete(
        path: "/api/periode/{id_periode}",
        summary: "Menghapus periode remunerasi jika belum memiliki data perhitungan (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Manajemen Periode"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "path", required: true, schema: new OA\Schema(type: "integer", example: 3))
        ],
        responses: [
            new OA\Response(response: 200, description: "Periode berhasil dihapus"),
            new OA\Response(response: 422, description: "Periode sudah memiliki data perhitungan")
        ]
    )]
    public function periodeDestroy() {}

    #[OA\Post(
        path: "/api/pegawai",
        summary: "Menambahkan data master pegawai baru (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nik", "nama_pegawai"],
                properties: [
                    new OA\Property(property: "id_pegawai", type: "string", example: "PEG-020"),
                    new OA\Property(property: "nik", type: "string", example: "3509211205950020"),
                    new OA\Property(property: "nip", type: "string", example: "199001012020121001"),
                    new OA\Property(property: "nama_pegawai", type: "string", example: "dr. Siti Aminah, Sp.A"),
                    new OA\Property(property: "profesi", type: "string", example: "Dokter Spesialis Anak"),
                    new OA\Property(property: "jabatan", type: "string", example: "Dokter Madya"),
                    new OA\Property(property: "unit_kerja", type: "string", example: "Poli Anak")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Pegawai berhasil ditambahkan"),
            new OA\Response(response: 422, description: "Validasi gagal")
        ]
    )]
    public function pegawaiStore() {}

    #[OA\Put(
        path: "/api/pegawai/{id_pegawai}",
        summary: "Memperbarui data master pegawai & sinkronisasi ke akun tertaut (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "nik", type: "string", example: "3509211205950020"),
                    new OA\Property(property: "nip", type: "string", example: "199001012020121001"),
                    new OA\Property(property: "nama_pegawai", type: "string", example: "dr. Siti Aminah, Sp.A"),
                    new OA\Property(property: "profesi", type: "string", example: "Dokter Spesialis Anak"),
                    new OA\Property(property: "jabatan", type: "string", example: "Dokter Madya"),
                    new OA\Property(property: "unit_kerja", type: "string", example: "Poli Anak")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Pegawai berhasil diperbarui"),
            new OA\Response(response: 404, description: "Pegawai tidak ditemukan")
        ]
    )]
    public function pegawaiUpdate() {}

    #[OA\Delete(
        path: "/api/pegawai/{id_pegawai}",
        summary: "Menghapus data master pegawai (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        parameters: [
            new OA\Parameter(name: "id_pegawai", in: "path", required: true, schema: new OA\Schema(type: "string", example: "PEG-020"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Pegawai berhasil dihapus"),
            new OA\Response(response: 404, description: "Pegawai tidak ditemukan")
        ]
    )]
    public function pegawaiDestroy() {}

    #[OA\Get(
        path: "/api/user/dashboard/detail-tindakan",
        summary: "Menampilkan rincian jumlah tindakan riil per kategori untuk Tenaga Medis (RingkasanTindakan)",
        security: [["sanctum" => []]],
        tags: ["Dashboard"],
        parameters: [
            new OA\Parameter(name: "id_periode", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 3)),
            new OA\Parameter(name: "id_pegawai", in: "query", required: false, description: "Opsional untuk Super Admin / Ketua Remunerasi", schema: new OA\Schema(type: "string", example: "PEG-001"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Detail tindakan tenaga medis berhasil dimuat"),
            new OA\Response(response: 404, description: "Data periode atau tenaga medis tidak ditemukan")
        ]
    )]
    public function userDetailTindakan() {}

    #[OA\Post(
        path: "/api/pegawai/sync-simpeg",
        summary: "Sinkronisasi data tenaga medis dari SIMPEG & penautan otomatis relasi akun (Khusus Super Admin)",
        security: [["sanctum" => []]],
        tags: ["Pegawai"],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: "items",
                        type: "array",
                        description: "Opsional: daftar data pegawai SIMPEG jika dikirim manual via payload",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "nik", type: "string", example: "3509211205950001"),
                                new OA\Property(property: "nip", type: "string", example: "198501152010011001"),
                                new OA\Property(property: "nama_pegawai", type: "string", example: "dr. Arif Rahman, Sp.A"),
                                new OA\Property(property: "profesi", type: "string", example: "Dokter Spesialis Anak"),
                                new OA\Property(property: "jabatan", type: "string", example: "Dokter Madya"),
                                new OA\Property(property: "unit_kerja", type: "string", example: "Poli Anak")
                            ]
                        )
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Sinkronisasi SIMPEG berhasil dijalankan")
        ]
    )]
    public function pegawaiSyncSimpeg() {}
}