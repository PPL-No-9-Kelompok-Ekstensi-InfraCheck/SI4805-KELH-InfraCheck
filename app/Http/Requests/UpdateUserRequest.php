<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasIndonesianValidationMessages;
use App\Http\Requests\Concerns\RestrictsAssignableRoles;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    use HasIndonesianValidationMessages;
    use RestrictsAssignableRoles;

    /**
     * Menentukan apakah pengguna yang mengirim request boleh melakukan aksi ini.
     * Pengelolaan data pengguna hanya untuk pemegang hak akses Ubah Pengguna,
     * dan pengguna non-Admin tidak boleh mengelola akun Admin.
     */
    public function authorize(): bool
    {
        $actor = $this->user();

        if ($actor === null || ! $actor->hasPermission('users.update')) {
            return false;
        }

        $target = $this->route('user');

        return ! (
            $target instanceof User
            && ! $actor->isAdmin()
            && $target->isAdmin()
        );
    }

    /**
     * Aturan validasi untuk memperbarui data pengguna.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return array_merge($this->userIdentityRules($user?->id_pengguna), [
            'id_peran' => $this->roleAssignmentRules(),
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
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
            $this->passwordMessages('Password')
        );
    }
}
