<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasIndonesianValidationMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use HasIndonesianValidationMessages;

    /**
     * Menentukan apakah pengguna yang mengirim request boleh mengubah profilnya.
     *
     * Seluruh role memiliki hak akses dashboard.view, sehingga hak akses ini
     * dipakai sebagai penanda akun aktif tanpa menambah permission baru.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('dashboard.view') ?? false;
    }

    /**
     * Aturan validasi untuk memperbarui profil pribadi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->userIdentityRules($this->user()?->id_pengguna);
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->userIdentityMessages('Nama', includeOptionalMax: true);
    }
}
