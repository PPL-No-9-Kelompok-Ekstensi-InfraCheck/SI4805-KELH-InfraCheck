<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    /**
     * Pastikan pengguna adalah Admin aktif dan memiliki hak akses aksi ruangan terkait.
     */
    public function authorize(): bool
    {
        return Gate::allows('manage-rooms')
            && $this->user()?->hasPermission($this->isMethod('post') ? 'rooms.create' : 'rooms.update') === true;
    }

    /**
     * Normalisasi spasi berlebih pada input string ruangan sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['kode_ruangan', 'nama_ruangan'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized[$field] = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Aturan validasi tambah dan ubah data ruangan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_gedung' => ['bail', 'required', 'integer', Rule::exists('buildings', 'id_gedung')],
            'kode_ruangan' => ['bail', 'required', 'string', 'max:255'],
            'nama_ruangan' => ['bail', 'required', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_gedung.required' => 'Gedung wajib dipilih.',
            'id_gedung.integer' => 'Pilihan gedung tidak valid.',
            'id_gedung.exists' => 'Gedung yang dipilih tidak tersedia.',
            'kode_ruangan.required' => 'Kode ruangan wajib diisi.',
            'kode_ruangan.string' => 'Kode ruangan harus berupa teks.',
            'kode_ruangan.max' => 'Kode ruangan maksimal 255 karakter.',
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
            'nama_ruangan.string' => 'Nama ruangan harus berupa teks.',
            'nama_ruangan.max' => 'Nama ruangan maksimal 255 karakter.',
        ];
    }
}
