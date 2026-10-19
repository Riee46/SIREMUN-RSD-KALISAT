<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\Request;

class PegawaiController extends Controller
{
    /**
     * Menampilkan daftar data pegawai
     * Akses: Super Admin & Ketua Remunerasi
     */
    public function index(Request $request)
    {
        $query = Pegawai::with('akun');

        // Fitur Pencarian (Berdasarkan Nama, NIP, atau NIK)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pegawai', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // Filter Unit Kerja
        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', $request->unit_kerja);
        }

        // Filter Profesi
        if ($request->filled('profesi')) {
            $query->where('profesi', $request->profesi);
        }

        $perPage = $request->input('per_page', 10);
        $pegawai = $query->orderBy('nama_pegawai', 'asc')->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar data pegawai berhasil dimuat',
            'data' => $pegawai
        ], 200);
    }

    /**
     * Menampilkan detail lengkap data satu pegawai (Data SIMPEG)
     * Akses: Super Admin & Ketua Remunerasi
     */
    public function show($id_pegawai)
    {
        // Cari berdasarkan id_pegawai, NIP, atau NIK
        $pegawai = Pegawai::with('akun')
            ->where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan dalam sistem SIMPEG RSD Kalisat'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail data pegawai berhasil dimuat',
            'data' => [
                'detail_simpeg' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nik' => $pegawai->nik,
                    'nip' => $pegawai->nip,
                    'nama_pegawai' => $pegawai->nama_pegawai,
                    'profesi' => $pegawai->profesi,
                    'jabatan' => $pegawai->jabatan,
                    'unit_kerja' => $pegawai->unit_kerja,
                    'sumber_data' => $pegawai->sumber_data ?? 'SIMPEG',
                    'terdaftar_sejak' => $pegawai->created_at?->format('d-m-Y H:i'),
                ],
                'informasi_akun' => $pegawai->akun ? [
                    'id_akun' => $pegawai->akun->id_akun,
                    'role' => $pegawai->akun->role,
                    'email' => $pegawai->akun->email,
                    'nomor_whatsapp' => $pegawai->akun->nomor_whatsapp,
                    'status_akun' => 'Aktif',
                ] : null
            ]
        ], 200);
    }
}