<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna yang mengirim request boleh mengajukan laporan.
     * Pembuatan laporan hanya untuk pemegang hak akses Tambah Laporan.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('reports.create') ?? false;
    }

    /**
     * Menormalisasi input sebelum validasi berjalan.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('deskripsi_kerusakan') && is_string($this->input('deskripsi_kerusakan'))) {
            $this->merge([
                'deskripsi_kerusakan' => trim($this->input('deskripsi_kerusakan')),
            ]);
        }
    }

    /**
     * Aturan validasi untuk pengajuan laporan kerusakan baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_perangkat' => ['required', 'integer', 'exists:devices,id_perangkat'],
            'id_urgensi' => ['required', 'integer', 'exists:urgency_levels,id_urgensi'],
            'deskripsi_kerusakan' => ['required', 'string', 'min:10', 'max:5000'],
            'foto' => ['nullable', 'array', 'max:5'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
            'id_perangkat.required' => 'Perangkat wajib dipilih.',
            'id_perangkat.exists' => 'Perangkat yang dipilih tidak ditemukan.',
            'id_urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'id_urgensi.exists' => 'Tingkat urgensi yang dipilih tidak valid.',
            'deskripsi_kerusakan.required' => 'Deskripsi kerusakan wajib diisi.',
            'deskripsi_kerusakan.min' => 'Deskripsi kerusakan minimal :min karakter.',
            'deskripsi_kerusakan.max' => 'Deskripsi kerusakan maksimal :max karakter.',
            'foto.array' => 'Daftar foto dokumentasi tidak valid.',
            'foto.max' => 'Maksimal :max foto dokumentasi yang dapat diunggah.',
            'foto.*.image' => 'Berkas harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ];
    }
}
