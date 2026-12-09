<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Akun;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    protected WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Cari akun berdasarkan berbagai variasi format nomor WhatsApp (08..., 628..., +628...)
     */
    private function findAkunByPhone(?string $phone): ?Akun
    {
        $candidates = $this->whatsAppService->phoneCandidates($phone);
        if (empty($candidates)) {
            return null;
        }

        return Akun::with('pegawai')
            ->where(function ($q) use ($candidates) {
                $q->whereIn('nomor_whatsapp', $candidates);
                if (Schema::hasColumn('akun', 'no_wa')) {
                    $q->orWhereIn('no_wa', $candidates);
                }
                if (Schema::hasColumn('akun', 'no_hp')) {
                    $q->orWhereIn('no_hp', $candidates);
                }
            })
            ->first();
    }

    /**
     * Login User & Menerbitkan Token Sanctum via NIK dan Password
     */
    public function login(LoginRequest $request)
    {
        $akun = Akun::with('pegawai')->where('nik', $request->nik)->first();

        if (!$akun || !Hash::check($request->password, $akun->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'NIK atau password salah'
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
                    'nik' => $akun->nik,
                    'nip' => $akun->nip ?? $akun->pegawai?->nip,
                    'nama' => $akun->pegawai?->nama_pegawai ?? $akun->nama ?? 'Pegawai',
                    'profesi' => $akun->pegawai?->profesi ?? $akun->profesi,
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
                'nik' => $user->nik,
                'nip' => $user->nip ?? $user->pegawai?->nip,
                'nama' => $user->pegawai?->nama_pegawai ?? $user->nama,
                'profesi' => $user->pegawai?->profesi ?? $user->profesi,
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
    public function updateProfile(Request $request)
    {
        $akun = $request->user();

        $passwordLama = $request->input('password_lama') ?? $request->input('old_password');
        $passwordBaru = $request->input('password_baru') ?? $request->input('password') ?? $request->input('new_password');
        $konfirmasiPassword = $request->input('konfirmasi_password')
            ?? $request->input('password_baru_confirmation')
            ?? $request->input('password_confirmation');
        $noWa = $request->input('nomor_whatsapp') ?? $request->input('no_wa');

        $errors = [];

        // 1. Validasi Email
        if ($request->exists('email') && (empty($request->email) || !filter_var($request->email, FILTER_VALIDATE_EMAIL))) {
            $errors['email'] = ['Format email tidak valid.'];
        } elseif ($request->filled('email')) {
            $emailExists = Akun::where('email', $request->email)
                ->where('id_akun', '!=', $akun->id_akun)
                ->exists();
            if ($emailExists) {
                $errors['email'] = ['Email sudah digunakan oleh akun lain.'];
            }
        }

        // 2. Validasi Nomor WhatsApp (10-15 digit angka)
        if ($noWa !== null && $noWa !== '') {
            if (!preg_match('/^[0-9]{10,15}$/', (string) $noWa)) {
                $errors['nomor_whatsapp'] = ['Nomor WhatsApp tidak valid. Gunakan 10–15 digit.'];
                if ($request->has('no_wa')) {
                    $errors['no_wa'] = ['Nomor WhatsApp tidak valid. Gunakan 10–15 digit.'];
                }
            }
        }

        // 3. Validasi Password Lama (Wajib diisi dan harus sesuai)
        if (empty($passwordLama) || !Hash::check($passwordLama, $akun->password)) {
            $errors['password_lama'] = ['Password Lama salah atau wajib diisi.'];
        }

        // 4. Validasi Password Baru (Minimal 8 karakter, kombinasi huruf dan angka)
        if (!empty($passwordBaru) || !empty($konfirmasiPassword)) {
            if (empty($passwordBaru) || !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', (string) $passwordBaru)) {
                $errors['password_baru'] = ['Password Baru minimal 8 karakter, termasuk huruf dan angka.'];
            }
            if ($passwordBaru !== $konfirmasiPassword) {
                $errors['konfirmasi_password'] = ['Konfirmasi Password tidak sesuai.'];
            }
        }

        if (!empty($errors)) {
            $firstMessage = collect($errors)->flatten()->first();
            return response()->json([
                'status' => 'error',
                'message' => $firstMessage,
                'errors' => $errors
            ], 422);
        }

        if ($request->filled('email')) {
            $akun->email = $request->email;
        }

        if (!empty($noWa)) {
            if (Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $akun->nomor_whatsapp = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_wa')) {
                $akun->no_wa = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_hp')) {
                $akun->no_hp = $noWa;
            }
        }

        if (!empty($passwordBaru)) {
            $akun->password = Hash::make($passwordBaru);
        }

        $akun->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Profil Berhasil Diubah',
            'data' => $akun->load('pegawai')
        ], 200);
    }

    /**
     * Request OTP Pemulihan Password via WhatsApp Gateway (Disimpan di Cache 5 Menit)
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nomor_whatsapp' => 'required|string',
        ], [
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Cek apakah nomor WhatsApp terdaftar (mendukung format 08... maupun 628... / +628...)
        $akun = $this->findAkunByPhone($request->nomor_whatsapp);

        if (!$akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nomor WhatsApp tidak terdaftar di sistem SIREMUN RSD Kalisat',
            ], 422);
        }

        // 1. Generate OTP 6 digit acak
        $otp = (string) random_int(100000, 999999);

        // 2. Simpan OTP di Laravel Cache selama 5 Menit menggunakan key ternormalisasi
        $targetPhone = $akun->nomor_whatsapp ?: $request->nomor_whatsapp;
        $normalizedPhone = $this->whatsAppService->normalizePhone($targetPhone) ?: trim($request->nomor_whatsapp);
        Cache::put('otp_' . $normalizedPhone, $otp, now()->addMinutes(5));
        if (trim($request->nomor_whatsapp) !== $normalizedPhone) {
            Cache::put('otp_' . trim($request->nomor_whatsapp), $otp, now()->addMinutes(5));
        }

        // 3. Kirim pesan OTP melalui WhatsAppService (Gateway atau Fallback Simulasi)
        $namaUser = $akun->pegawai?->nama_pegawai ?? $akun->nama ?? null;
        $waResult = $this->whatsAppService->sendOtpMessage($targetPhone, $otp, $namaUser);

        Log::info("Kode OTP diterbitkan untuk {$normalizedPhone}: {$otp} (WA Terkirim: " . ($waResult['success'] ? 'ya' : 'tidak') . ')');

        $isLiveGatewaySent = !empty($waResult['success']) && empty($waResult['simulated']);

        return response()->json([
            'status' => 'success',
            'message' => $isLiveGatewaySent
                ? 'Kode OTP berhasil dikirim ke WhatsApp Anda. Berlaku selama 5 menit.'
                : 'Kode OTP berhasil diterbitkan. Berlaku selama 5 menit.',
            'data' => [
                'nomor_whatsapp' => $request->nomor_whatsapp,
                'expired_in' => '5 menit',
                'wa_terkirim' => (bool) ($waResult['success'] ?? false),
                'wa_simulated' => (bool) ($waResult['simulated'] ?? false),
                // Disertakan saat mode debug atau simulasi sebelum WA_GATEWAY_URL eksternal aktif
                'otp_testing' => (config('app.debug') || !empty($waResult['simulated'])) ? $otp : null,
            ]
        ], 200);
    }

    /**
     * Verifikasi Kode OTP
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nomor_whatsapp' => 'required|string',
            'otp_code' => 'required|string',
        ], [
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'otp_code.required' => 'Kode OTP wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $rawPhone = trim((string) $request->nomor_whatsapp);
        $normalizedPhone = $this->whatsAppService->normalizePhone($rawPhone) ?: $rawPhone;

        $cachedOtp = Cache::get('otp_' . $normalizedPhone) ?? Cache::get('otp_' . $rawPhone);

        // Validasi kecocokan dan status kedaluwarsa
        if (!$cachedOtp || (string) $cachedOtp !== trim((string) $request->otp_code)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode OTP salah atau telah kedaluwarsa (masa berlaku 5 menit)',
            ], 422);
        }

        // Langsung hanguskan OTP setelah verifikasi berhasil (one-time use)
        Cache::forget('otp_' . $normalizedPhone);
        Cache::forget('otp_' . $rawPhone);

        // Terbitkan token reset sementara yang juga berlaku selama 5 menit di Cache
        $resetToken = Str::random(60);
        Cache::put('reset_token_' . $resetToken, $normalizedPhone, now()->addMinutes(5));

        return response()->json([
            'status' => 'success',
            'message' => 'Kode OTP valid. Silakan atur password baru.',
            'data' => [
                'reset_token' => $resetToken,
                'expired_in' => '5 menit'
            ]
        ], 200);
    }

    /**
     * Reset Password dengan Reset Token
     */
    public function resetPassword(Request $request)
    {
        // Dukung baik password_confirmation maupun konfirmasi_password
        if (!$request->filled('password_confirmation') && $request->filled('konfirmasi_password')) {
            $request->merge([
                'password_confirmation' => $request->input('konfirmasi_password'),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'reset_token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'reset_token.required' => 'Token reset wajib disertakan.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi Password tidak sesuai.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Ambil nomor WhatsApp dari reset_token di Cache
        $tokenKey = 'reset_token_' . $request->reset_token;
        $nomorWhatsapp = Cache::get($tokenKey);

        if (!$nomorWhatsapp) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi pemulihan password tidak valid atau telah kedaluwarsa.',
            ], 422);
        }

        $akun = $this->findAkunByPhone((string) $nomorWhatsapp);

        if (!$akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun tidak ditemukan.',
            ], 404);
        }

        $akun->update([
            'password' => Hash::make($request->password)
        ]);

        Cache::forget($tokenKey);

        return response()->json([
            'status' => 'success',
            'message' => 'Password berhasil diperbarui. Silakan login kembali dengan password baru.',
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
