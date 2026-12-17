<?php

namespace App\Http\Requests;

use App\Enums\Kondisi;
use App\Models\Device;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna boleh menyimpan atau memperbarui perangkat.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->isAdmin()) {
            return false;
        }

        return $user->hasPermission($this->isMethod('post') ? 'devices.create' : 'devices.update');
    }

    /**
     * Normalisasi spasi berlebih pada input string sebelum validasi unik.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['kode_aset', 'nama_perangkat'] as $field) {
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
     * Aturan validasi tambah dan ubah data perangkat.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $uniqueCode = Rule::unique('devices', 'kode_aset');
        $device = $this->route('device');

        if ($device instanceof Device) {
            $uniqueCode->ignore($device->getKey(), 'id_perangkat');
        }

        return [
            'id_jenis' => ['required', 'exists:device_types,id_jenis'],
            'id_ruangan' => ['required', 'exists:rooms,id_ruangan'],
            'kode_aset' => ['required', 'string', 'max:50', $uniqueCode],
            'nama_perangkat' => ['required', 'string', 'max:150'],
            'kondisi' => ['required', Rule::enum(Kondisi::class)],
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
            'id_jenis.required' => 'Jenis perangkat wajib dipilih.',
            'id_jenis.exists' => 'Jenis perangkat yang dipilih tidak valid.',
            'id_ruangan.required' => 'Ruangan wajib dipilih.',
            'id_ruangan.exists' => 'Ruangan yang dipilih tidak valid.',
            'kode_aset.required' => 'Kode inventaris wajib diisi.',
            'kode_aset.unique' => 'Kode inventaris sudah digunakan perangkat lain.',
            'nama_perangkat.required' => 'Nama perangkat wajib diisi.',
            'kondisi.required' => 'Kondisi perangkat wajib dipilih.',
            'kondisi.enum' => 'Kondisi perangkat tidak valid.',
        ];
    }
}
