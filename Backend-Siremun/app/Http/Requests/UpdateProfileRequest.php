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
            'password_lama' => [
                'nullable',
                'required_with:password_baru',
                'string',
            ],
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
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_whatsapp.unique' => 'Nomor WhatsApp sudah digunakan oleh akun lain.',
            'password_lama.required_with' => 'Password lama wajib diisi jika ingin mengganti password baru.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];
    }
}