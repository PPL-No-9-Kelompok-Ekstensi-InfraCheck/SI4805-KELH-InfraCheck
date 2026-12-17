<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait HasIndonesianValidationMessages
{
    /**
     * Aturan validasi standar untuk data identitas dan kontak pengguna.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function userIdentityRules(?int $ignoreUserId = null): array
    {
        $emailUnique = Rule::unique('users', 'email');
        $nimNipUnique = Rule::unique('users', 'nim_nip');

        if ($ignoreUserId !== null) {
            $emailUnique->ignore($ignoreUserId, 'id_pengguna');
            $nimNipUnique->ignore($ignoreUserId, 'id_pengguna');
        }

        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $emailUnique],
            'nim_nip' => ['nullable', 'string', 'max:255', $nimNipUnique],
            'unit' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan validasi standar untuk data identitas dan kontak pengguna.
     *
     * @return array<string, string>
     */
    protected function userIdentityMessages(
        string $namaLabel = 'Nama pengguna',
        bool $includeOptionalMax = false
    ): array {
        $messages = [
            'nama.required' => "{$namaLabel} wajib diisi.",
            'nama.max' => "{$namaLabel} maksimal 255 karakter.",
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'nim_nip.unique' => 'NIM/NIP sudah digunakan oleh pengguna lain.',
        ];

        if ($includeOptionalMax) {
            $messages['email.max'] = 'Email maksimal 255 karakter.';
            $messages['nim_nip.max'] = 'NIM/NIP maksimal 255 karakter.';
            $messages['unit.max'] = 'Unit maksimal 255 karakter.';
            $messages['kontak.max'] = 'Kontak maksimal 255 karakter.';
        }

        return $messages;
    }

    /**
     * Pesan validasi untuk penetapan role pengguna.
     *
     * @return array<string, string>
     */
    protected function roleAssignmentMessages(): array
    {
        return [
            'id_peran.required' => 'Role wajib dipilih.',
            'id_peran.exists' => 'Role yang dipilih tidak tersedia.',
            'id_peran.not_in' => 'Anda tidak dapat menetapkan role Admin.',
            'id_peran.in' => 'Role yang dipilih memiliki hak akses lebih luas daripada hak akses Anda.',
        ];
    }

    /**
     * Pesan validasi standar untuk field password.
     *
     * @return array<string, string>
     */
    protected function passwordMessages(
        string $label = 'Password',
        ?string $requiredMessage = null
    ): array {
        $messages = [
            'password.min' => "{$label} minimal 8 karakter.",
            'password.confirmed' => "Konfirmasi {$this->lowercaseFirst($label)} tidak cocok.",
        ];

        if ($requiredMessage !== null) {
            $messages['password.required'] = $requiredMessage;
        }

        return $messages;
    }

    private function lowercaseFirst(string $text): string
    {
        return mb_strtolower(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }
}
