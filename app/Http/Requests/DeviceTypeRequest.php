<?php

namespace App\Http\Requests;

use App\Models\DeviceType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceTypeRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna boleh menyimpan atau memperbarui jenis perangkat.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->isAdmin()) {
            return false;
        }

        return $user->hasPermission($this->isMethod('post') ? 'device-types.create' : 'device-types.update');
    }

    /**
     * Normalisasi spasi berlebih pada nama jenis sebelum validasi unik.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('nama_jenis');

        if (is_string($value)) {
            $this->merge([
                'nama_jenis' => preg_replace('/\s+/u', ' ', trim($value)) ?? '',
            ]);
        }
    }

    /**
     * Aturan validasi tambah dan ubah jenis perangkat.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $uniqueName = Rule::unique('device_types', 'nama_jenis');
        $deviceType = $this->route('device_type') ?? $this->route('deviceType');

        if ($deviceType instanceof DeviceType) {
            $uniqueName->ignore($deviceType->getKey(), 'id_jenis');
        }

        return [
            'id_kategori' => ['required', 'exists:infrastructure_categories,id_kategori'],
            'nama_jenis' => ['required', 'string', 'max:100', $uniqueName],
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
            'id_kategori.required' => 'Kategori infrastruktur wajib dipilih.',
            'id_kategori.exists' => 'Kategori yang dipilih tidak valid.',
            'nama_jenis.required' => 'Nama jenis perangkat wajib diisi.',
            'nama_jenis.unique' => 'Nama jenis perangkat sudah terdaftar.',
        ];
    }
}
