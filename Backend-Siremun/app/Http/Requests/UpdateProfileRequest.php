<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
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
                'confirmed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            // Alternatif 3: Nomor WA / Email Kosong
            'email.required' => 'Nomor WhatsApp/Email tidak boleh kosong!',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'nomor_whatsapp.required' => 'Nomor WhatsApp/Email tidak boleh kosong!',
            'nomor_whatsapp.unique' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',

            // Alternatif 1: Password lama tidak diisi saat ingin ganti password
            'password_lama.required_with' => 'Password lama wajib diisi untuk konfirmasi.',

            // Alternatif 4: Password baru tidak sama dengan konfirmasi
            'password_baru.confirmed' => 'Password baru dan konfirmasi password tidak sama.',
        ];
    }

    /**
     * Format respon error agar seragam dengan controller (HTTP 422)
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}