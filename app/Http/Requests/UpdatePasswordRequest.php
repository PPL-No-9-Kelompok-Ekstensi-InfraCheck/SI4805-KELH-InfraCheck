<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasIndonesianValidationMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    use HasIndonesianValidationMessages;

    /**
     * Menentukan apakah pengguna yang mengirim request boleh mengubah password.
     *
     * Seluruh role memiliki hak akses dashboard.view, sehingga hak akses ini
     * dipakai sebagai penanda akun aktif tanpa menambah permission baru.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('dashboard.view') ?? false;
    }

    /**
     * Aturan validasi untuk mengubah password pribadi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
            ],
        ];
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(
            [
                'current_password.required' => 'Password lama wajib diisi.',
                'current_password.current_password' => 'Password lama tidak sesuai.',
                'password.different' => 'Password baru harus berbeda dari password lama.',
            ],
            $this->passwordMessages('Password baru', 'Password baru wajib diisi.')
        );
    }
}
