<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Ambil ID Akun milik user yang sedang login
        $userId = $this->user()->id_akun;

        return [
            'email' => [
                'required',
                'email',
                // Pengecekan unik, tapi abaikan email milik user ini sendiri
                Rule::unique('akun', 'email')->ignore($userId, 'id_akun'),
            ],
            'nomor_whatsapp' => [
                'required',
                'string',
                'min:10',
                'max:15',
                // Pengecekan unik, tapi abaikan nomor WA milik user ini sendiri
                Rule::unique('akun', 'nomor_whatsapp')->ignore($userId, 'id_akun'),
            ],
            'password_lama' => [
                'nullable',
                'required_with:password_baru', // Wajib diisi JIKA password baru diisi
                'string',
            ],
            'password_baru' => [
                'nullable',
                'string',
                'min:6',
                'confirmed', // Akan otomatis mengecek kecocokan dengan kolom password_baru_confirmation
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_whatsapp.min' => 'Nomor WhatsApp minimal terdiri dari 10 digit angka.',
            'nomor_whatsapp.max' => 'Nomor WhatsApp maksimal terdiri dari 15 digit angka.',
            'nomor_whatsapp.unique' => 'Nomor WhatsApp ini sudah terdaftar pada akun lain.',
            'password_lama.required_with' => 'Kata sandi lama wajib dimasukkan untuk memverifikasi perubahan kata sandi.',
            'password_baru.min' => 'Kata sandi baru minimal harus terdiri dari 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ];
    }
}