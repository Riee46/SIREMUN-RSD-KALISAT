<<<<<<< HEAD
# SIREMUN — Sistem Informasi Remunerasi RSD Kalisat Jember

**SIREMUN** adalah sistem informasi berbasis web yang dirancang untuk mengelola perhitungan, validasi, verifikasi, pelaporan, hingga distribusi slip gaji remunerasi pegawai/dokter di **RSD Kalisat Jember** secara terstruktur dan transparan.

Proyek ini dikembangkan sebagai bagian dari Program Magang / Capstone Project Fakultas Ilmu Komputer, Universitas Jember.

---

## Arsitektur & Teknologi

Repositori ini menggunakan struktur *monorepo* yang terdiri dari dua bagian utama:

* **`Backend-Siremun`** — REST API berbasis **Laravel** (PHP 8.4) dengan autentikasi **Laravel Sanctum**, dokumentasi interaktif **OpenAPI/Swagger**, integrasi impor Excel multi-sheet, generator PDF slip gaji, serta layanan notifikasi WhatsApp.
* **`Frontend-Siremun`** — Antarmuka pengguna berbasis **React** & **Vite**.
* **WhatsApp Gateway (`wa-gateway`)** — Layanan terpisah berbasis **Node.js (Express & Baileys)** yang di-*deploy* di cPanel (`siremun.rsdkalisat.com/wa-api`) untuk pengiriman otomatis slip gaji remunerasi ke WhatsApp pegawai.

---

## Fitur Utama

1. **Autentikasi & Manajemen Akses (RBAC)**
   * Login menggunakan NIK dengan **Laravel Sanctum** (Bearer Token).
   * Pemulihan akun (*Forgot Password*) menggunakan kode OTP berbasis **Laravel Cache** (stateless, TTL 5 menit).
   * Pembagian hak akses untuk 3 peran: **Pegawai/Dokter**, **Super Admin**, dan **Ketua Remunerasi**.

2. **Pengelolaan Data Pegawai & Akun**
   * Sinkronisasi dan pencarian data pegawai (NIP/NIK, unit kerja, paginasi).
   * CRUD Manajemen Akun Pengguna oleh Super Admin dengan validasi keunikan NIK dan penautan data pegawai.

3. **Siklus Remunerasi & Audit Trail**
   * Impor data jasa medis melalui file Excel multi-sheet dan *preview* sebelum disimpan.
   * Input manual dan kalkulasi otomatis remunerasi (*Fee-for-Service*: Rajal, Ranap, OK, Anestesi, Kepantasan).
   * Alur pengajuan verifikasi (`Belum Diajukan` → `Menunggu Verifikasi` → `Terverifikasi` / `Ditolak` dengan catatan revisi).
   * Pencatatan log **Riwayat Perubahan Remunerasi** (*Audit Trail*) dan **Riwayat Remunerasi Lintas Periode**.

4. **Slip Gaji PDF, Laporan & Notifikasi WhatsApp**
   * Pratinjau dan unduh slip gaji remunerasi dalam format PDF.
   * Ekspor dan rekapitulasi laporan remunerasi.
   * Pengiriman pesan rincian remunerasi beserta tautan unduh slip gaji PDF langsung ke WhatsApp pegawai melalui **WA Gateway**.

---

## Struktur Direktori

```text
SIREMUN-RSD-KALISAT/
├── Backend-Siremun/      # Aplikasi Backend (Laravel REST API)
├── Frontend-Siremun/     # Aplikasi Frontend (React + Vite)
└── .gitignore
```

---

## Panduan Instalasi Lokal

### 1. Backend (`Backend-Siremun`)
```bash
cd Backend-Siremun
composer install
cp .env.example .env
php artisan key:generate
```
Sesuaikan konfigurasi database dan variabel WhatsApp Gateway di file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=root
DB_PASSWORD=

WA_GATEWAY_URL=https://siremun.rsdkalisat.com/wa-api/send
WA_GATEWAY_TOKEN=token_anda
```
Jalankan migrasi database dan server lokal:
```bash
php artisan migrate --seed
php artisan serve
```

### 2. Frontend (`Frontend-Siremun`)
```bash
cd Frontend-Siremun
npm install
cp .env.example .env
npm run dev
```

---

## Tim Pengembang

* **Fakultas Ilmu Komputer — Universitas Jember**
* **Mitra Magang:** RSD Kalisat Jember
=======
# React + TypeScript + Vite

This template provides a minimal setup to get React working in Vite with HMR and some Oxlint rules.

Currently, two official plugins are available:

- [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react) uses [Oxc](https://oxc.rs)
- [@vitejs/plugin-react-swc](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react-swc) uses [SWC](https://swc.rs/)

## React Compiler

The React Compiler is not enabled on this template because of its impact on dev & build performances. To add it, see [this documentation](https://react.dev/learn/react-compiler/installation).

## Expanding the Oxlint configuration

If you are developing a production application, we recommend enabling type-aware lint rules by installing `oxlint-tsgolint` and editing `.oxlintrc.json`:

```json
{
  "$schema": "./node_modules/oxlint/configuration_schema.json",
  "plugins": ["react", "typescript", "oxc"],
  "options": {
    "typeAware": true
  },
  "rules": {
    "react/rules-of-hooks": "error",
    "react/only-export-components": ["warn", { "allowConstantExport": true }]
  }
}
```

See the [Oxlint rules documentation](https://oxc.rs/docs/guide/usage/linter/rules) for the full list of rules and categories.
>>>>>>> eeb9d1946a22b9b9468c529d00a08f4140a9fc96
