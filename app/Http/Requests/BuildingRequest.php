<?php

namespace App\Http\Requests;

use App\Models\Building;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BuildingRequest extends FormRequest
{
    /**
     * Pastikan pengguna adalah Admin aktif dan memiliki hak akses aksi gedung terkait.
     */
    public function authorize(): bool
    {
        return Gate::allows('manage-buildings')
            && $this->user()?->hasPermission($this->isMethod('post') ? 'buildings.create' : 'buildings.update') === true;
    }

    /**
     * Normalisasi spasi berlebih pada input string sebelum validasi unik dijalankan.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['kode_gedung', 'nama_gedung'] as $field) {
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
     * Aturan validasi tambah dan ubah data gedung.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uniqueCode = Rule::unique('buildings', 'kode_gedung');
        $building = $this->route('building');

        if ($building instanceof Building) {
            $uniqueCode->ignore($building->getKey(), 'id_gedung');
        }

        return [
            'kode_gedung' => ['bail', 'required', 'string', 'max:255', $uniqueCode],
            'nama_gedung' => ['bail', 'required', 'string', 'max:255'],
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
            'kode_gedung.required' => 'Kode gedung wajib diisi.',
            'kode_gedung.string' => 'Kode gedung harus berupa teks.',
            'kode_gedung.max' => 'Kode gedung maksimal 255 karakter.',
            'kode_gedung.unique' => 'Kode gedung sudah digunakan.',
            'nama_gedung.required' => 'Nama gedung wajib diisi.',
            'nama_gedung.string' => 'Nama gedung harus berupa teks.',
            'nama_gedung.max' => 'Nama gedung maksimal 255 karakter.',
        ];
    }
}
