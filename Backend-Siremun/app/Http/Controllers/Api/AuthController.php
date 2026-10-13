<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Akun;
use App\Models\OtpVerification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
     * Update Profil Akun Pengguna
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();

        // Deteksi jika user mencoba berinteraksi dengan form penggantian password
        // (mengisi password lama ATAU mengisi password baru)
        $isChangingPassword = $request->filled('password_lama') || $request->filled('password_baru');

        if ($isChangingPassword) {

            // 1. Validasi: Kata sandi lama wajib dimasukkan jika ingin mengubah sandi
            if (!$request->filled('password_lama')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Kata sandi lama wajib dimasukkan untuk memverifikasi perubahan kata sandi.'
                ], 422);
            }

            // 2. Validasi: Kata sandi baru wajib dimasukkan jika sudah mengisi sandi lama
            if (!$request->filled('password_baru')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Kata sandi baru wajib dimasukkan jika Anda ingin mengganti kata sandi saat ini.'
                ], 422);
            }

            // 3. Validasi: Cek kecocokan password lama dengan database
            if (!Hash::check($request->password_lama, $user->password)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Kata sandi lama yang Anda masukkan tidak cocok dengan data sistem kami.'
                ], 422);
            }

            // 4. Jika aman, perbarui object password
            $user->password = Hash::make($request->password_baru);
        }

        // Update data profil (Email & Nomor WA)
        $user->email = $request->email ?? $user->email;
        $user->nomor_whatsapp = $request->nomor_whatsapp ?? $user->nomor_whatsapp;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Data profil Anda berhasil diperbarui.',
            'data' => [
                'id_akun' => $user->id_akun,
                'nip' => $user->nip,
                'role' => $user->role,
                'email' => $user->email,
                'nomor_whatsapp' => $user->nomor_whatsapp,
            ]
        ], 200);
    }

    /**
     * Permintaan Kode OTP (Lupa Password via Nomor WhatsApp)
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'nomor_whatsapp' => 'required|string|exists:akun,nomor_whatsapp',
        ], [
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_whatsapp.exists' => 'Nomor WhatsApp tidak terdaftar dalam sistem.',
        ]);

        $user = Akun::where('nomor_whatsapp', $request->nomor_whatsapp)->first();

        // Buat 6 digit kode OTP acak
        $otpCode = (string) random_int(100000, 999999);
        $expiresAt = Carbon::now()->addMinutes(10);

        // Hapus/batalkan OTP aktif sebelumnya untuk nomor ini
        OtpVerification::where('nomor_whatsapp', $user->nomor_whatsapp)
            ->where('is_used', false)
            ->delete();

        // Simpan OTP baru ke database
        OtpVerification::create([
            'nomor_whatsapp' => $user->nomor_whatsapp,
            'otp_code' => $otpCode,
            'expires_at' => $expiresAt,
            'is_used' => false,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kode OTP berhasil dibuat dan dikirim ke nomor WhatsApp.',
            'data' => [
                'nomor_whatsapp' => Str::mask($user->nomor_whatsapp, '*', 4, -3),
                'otp_code_dev' => $otpCode, // Untuk mempermudah pengujian di FE
                'expires_at' => $expiresAt->toIso8601String(),
            ]
        ], 200);
    }

    /**
     * Verifikasi Kode OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'nomor_whatsapp' => 'required|string|exists:akun,nomor_whatsapp',
            'otp_code' => 'required|string|size:6',
        ], [
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_whatsapp.exists' => 'Nomor WhatsApp tidak terdaftar.',
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $otpRecord = OtpVerification::where('nomor_whatsapp', $request->nomor_whatsapp)
            ->where('otp_code', $request->otp_code)
            ->where('is_used', false)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode OTP tidak valid atau telah kedaluwarsa.'
            ], 422);
        }

        // Tandai OTP telah digunakan dan terbitkan token reset sementara
        $resetToken = Str::random(60);
        $otpRecord->update([
            'is_used' => true,
            'reset_token' => $resetToken,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kode OTP valid. Silakan lanjutkan penggantian password.',
            'data' => [
                'reset_token' => $resetToken,
            ]
        ], 200);
    }

    /**
     * Simpan Password Baru Menggunakan Token Reset
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'reset_token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'reset_token.required' => 'Token reset wajib disertakan.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $otpRecord = OtpVerification::where('reset_token', $request->reset_token)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token reset tidak valid atau telah kedaluwarsa.'
            ], 422);
        }

        $user = Akun::where('nomor_whatsapp', $otpRecord->nomor_whatsapp)->first();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun tidak ditemukan.'
            ], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        // Hapus token reset setelah berhasil digunakan
        $otpRecord->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Password berhasil diperbarui. Silakan login kembali dengan password baru.'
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