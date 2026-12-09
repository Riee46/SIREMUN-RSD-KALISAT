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
                'different:password_lama', // Menolak jika password_baru sama persis dengan password_lama
            ],
        ];
    }

    public function messages(): array
    {
        return [
            // Alternatif: Nomor WA / Email Kosong
            'email.required' => 'Nomor WhatsApp/Email tidak boleh kosong!',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'nomor_whatsapp.required' => 'Nomor WhatsApp/Email tidak boleh kosong!',
            'nomor_whatsapp.min' => 'Nomor WhatsApp tidak valid. Gunakan 10-15 digit.',
            'nomor_whatsapp.max' => 'Nomor WhatsApp tidak valid. Gunakan 10-15 digit.',
            'nomor_whatsapp.unique' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',

            // Alternatif 1: Password lama kosong saat password baru diisi
            'password_lama.required_with' => 'Password lama wajib diisi untuk konfirmasi.',

            // Alternatif 4: Password baru tidak sama dengan konfirmasi
            'password_baru.confirmed' => 'Password baru dan konfirmasi password tidak sama.',

            // Alternatif 5 (Alur Baru STR): Password baru tidak boleh sama dengan password lama
            'password_baru.different' => 'Password baru tidak boleh sama dengan Password lama.',
        ];
    }

    /**
     * Format respon galat agar seragam ditangkap frontend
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