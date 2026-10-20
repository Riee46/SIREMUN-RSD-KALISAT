<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\PerhitunganRemunerasi;
use Illuminate\Http\Request;

class PegawaiController extends Controller
{
    /**
     * Menampilkan daftar seluruh data pegawai (Fitur Pencarian & Filter)
     * Sesuai Dokumen Sprint 2 Poin 2.1.1 & 2.1.2
     */
    public function index(Request $request)
    {
        $query = Pegawai::with('akun');

        // Fitur Pencarian (Berdasarkan Nama Pegawai, NIP, atau NIK)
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

        // Dukungan Paginasi: jika per_page = 'all' tampilkan semua, jika tidak gunakan paginate
        if ($request->query('per_page') === 'all') {
            $pegawai = $query->orderBy('nama_pegawai', 'asc')->get();
        } else {
            $perPage = (int) $request->input('per_page', 10);
            $pegawai = $query->orderBy('nama_pegawai', 'asc')->paginate($perPage);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar data pegawai berhasil dimuat',
            'data' => $pegawai
        ], 200);
    }

    /**
     * Menampilkan detail lengkap data satu pegawai (Data SIMPEG & Akun)
     * Sesuai Dokumen Sprint 2 Poin 2.1.1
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
                'id_pegawai' => $pegawai->id_pegawai,
                'nik' => $pegawai->nik,
                'nip' => $pegawai->nip,
                'nama_pegawai' => $pegawai->nama_pegawai,
                'profesi' => $pegawai->profesi,
                'jabatan' => $pegawai->jabatan,
                'unit_kerja' => $pegawai->unit_kerja,
                'sumber_data' => $pegawai->sumber_data ?? 'SIMPEG',
                'terdaftar_sejak' => $pegawai->created_at?->format('d-m-Y H:i'),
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

    /**
     * Melihat Riwayat Remunerasi Pegawai Berdasarkan Periode
     * Sesuai Dokumen Sprint 2 Poin 2.1.3
     */
    public function riwayatRemunerasi(Request $request, $id_pegawai)
    {
        $pegawai = Pegawai::where('id_pegawai', $id_pegawai)
            ->orWhere('nip', $id_pegawai)
            ->orWhere('nik', $id_pegawai)
            ->first();

        if (!$pegawai) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pegawai tidak ditemukan'
            ], 404);
        }

        $idPeriode = $request->query('id_periode');

        $query = PerhitunganRemunerasi::with('periode')
            ->where('id_pegawai', $pegawai->id_pegawai);

        if ($idPeriode) {
            $query->where('id_periode', $idPeriode);
        }

        $riwayat = $query->orderBy('id_periode', 'desc')->get();

        if ($riwayat->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Riwayat remunerasi tidak tersedia pada periode ini',
                'data' => []
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Riwayat remunerasi pegawai berhasil dimuat',
            'data' => [
                'pegawai' => [
                    'id_pegawai' => $pegawai->id_pegawai,
                    'nama_pegawai' => $pegawai->nama_pegawai,
                    'nip' => $pegawai->nip,
                    'profesi' => $pegawai->profesi,
                ],
                'riwayat' => $riwayat
            ]
        ], 200);
    }
}