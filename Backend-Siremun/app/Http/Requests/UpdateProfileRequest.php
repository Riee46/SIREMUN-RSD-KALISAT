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
        $userId = $this->user()->id_akun;

        return [
            'email' => [
                'required',
                'email',
                Rule::unique('akun', 'email')->ignore($userId, 'id_akun'),
            ],
            'nomor_whatsapp' => [
                'required',
                'string',
                'min:10',
                'max:15',
                Rule::unique('akun', 'nomor_whatsapp')->ignore($userId, 'id_akun'),
            ],
            // Sandi lama HANYA wajib jika sandi baru diisi
            'password_lama' => [
                'nullable',
                'required_with:password_baru',
                'string',
            ],
            // Sandi baru bersifat opsional (tidak dipaksa jika sandi lama terisi/autofill)
            'password_baru' => [
                'nullable',
                'string',
                'min:6',
                'confirmed',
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
            'nomor_whatsapp.min' => 'Nomor WhatsApp minimal terdiri dari 10 digit.',
            'nomor_whatsapp.max' => 'Nomor WhatsApp maksimal terdiri dari 15 digit.',
            'nomor_whatsapp.unique' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',

            // Pesan validasi sesuai kesepakatan
            'password_lama.required_with' => 'Kata sandi lama wajib dimasukkan jika Anda ingin membuat kata sandi baru.',
            'password_baru.min' => 'Kata sandi baru minimal harus terdiri dari 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ];
    }
}