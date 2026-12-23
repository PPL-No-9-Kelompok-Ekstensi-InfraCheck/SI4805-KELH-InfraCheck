<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasIndonesianValidationMessages;
use App\Http\Requests\Concerns\RestrictsAssignableRoles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    use HasIndonesianValidationMessages;
    use RestrictsAssignableRoles;

    /**
     * Menentukan apakah pengguna yang mengirim request boleh melakukan aksi ini.
     * Pembuatan pengguna hanya untuk pemegang hak akses Tambah Pengguna.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('users.create') ?? false;
    }

    /**
     * Aturan validasi untuk membuat pengguna baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->userIdentityRules(), [
            'id_peran' => $this->roleAssignmentRules(),
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'akun_aktif' => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(
            $this->userIdentityMessages('Nama pengguna'),
            $this->roleAssignmentMessages(),
            $this->passwordMessages('Password', 'Password wajib diisi saat membuat pengguna baru.')
        );
    }
}
