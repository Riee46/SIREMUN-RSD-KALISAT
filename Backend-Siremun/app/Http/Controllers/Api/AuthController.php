<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Akun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Login User & Menerbitkan Token Sanctum
     */
    public function login(LoginRequest $request)
    {
        $akun = Akun::with('pegawai')->where('nip', $request->nip)->first();

        if (!$akun || !Hash::check($request->password, $akun->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'NIP atau password salah'
            ], 401);
        }

        $token = $akun->createToken('auth_token', [$akun->role])->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil',
            'data' => [
                'token' => $token,
                'user' => [
                    'id_akun' => $akun->id_akun,
                    'nip' => $akun->nip,
                    'nama' => $akun->pegawai?->nama_pegawai ?? 'Pegawai',
                    'profesi' => $akun->pegawai?->profesi,
                    'jabatan' => $akun->pegawai?->jabatan,
                    'role' => $akun->role,
                    'email' => $akun->email,
                    'nomor_whatsapp' => $akun->nomor_whatsapp
                ]
            ]
        ], 200);
    }

    /**
     * Ambil Profil Pengguna Login & Relasi Pegawai SIMPEG
     */
    public function profile(Request $request)
    {
        $user = $request->user()->load('pegawai');

        return response()->json([
            'status' => 'success',
            'message' => 'Profil berhasil dimuat',
            'data' => [
                'id_akun' => $user->id_akun,
                'nip' => $user->nip,
                'role' => $user->role,
                'email' => $user->email,
                'nomor_whatsapp' => $user->nomor_whatsapp,
                'pegawai' => $user->pegawai ? [
                    'id_pegawai' => $user->pegawai->id_pegawai,
                    'nama_pegawai' => $user->pegawai->nama_pegawai,
                    'profesi' => $user->pegawai->profesi,
                    'jabatan' => $user->pegawai->jabatan,
                    'unit_kerja' => $user->pegawai->unit_kerja,
                ] : null
            ]
        ], 200);
    }

    /**
     * Logout & Revoke Access Token
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil'
        ], 200);
    }
}