<?php

namespace App\Http\Requests\Concerns;

trait HasReportValidation
{
    /**
     * Menormalisasi input deskripsi kerusakan sebelum validasi berjalan.
     */
    protected function prepareForValidation(): void
    {
        $deskripsi = $this->input('deskripsi_kerusakan');

        if (is_string($deskripsi)) {
            $this->merge([
                'deskripsi_kerusakan' => trim($deskripsi),
            ]);
        }
    }

    /**
     * Aturan validasi dasar yang dipakai saat membuat maupun memperbarui laporan.
     *
     * @return array<string, array<int, string>>
     */
    protected function aturanDasarLaporan(): array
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
     * Pesan validasi dasar laporan dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    protected function pesanDasarLaporan(): array
    {
        return array_merge(
            $this->pesanBidangUtama(),
            $this->pesanFotoDokumentasi(),
        );
    }

    /**
     * Pesan validasi untuk perangkat, urgensi, dan deskripsi kerusakan.
     *
     * @return array<string, string>
     */
    private function pesanBidangUtama(): array
    {
        return [
            'id_perangkat.required' => 'Perangkat wajib dipilih.',
            'id_perangkat.exists' => 'Perangkat yang dipilih tidak ditemukan.',
            'id_urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'id_urgensi.exists' => 'Tingkat urgensi yang dipilih tidak valid.',
            'deskripsi_kerusakan.required' => 'Deskripsi kerusakan wajib diisi.',
            'deskripsi_kerusakan.min' => 'Deskripsi kerusakan minimal :min karakter.',
            'deskripsi_kerusakan.max' => 'Deskripsi kerusakan maksimal :max karakter.',
        ];
    }

    /**
     * Pesan validasi untuk unggahan foto dokumentasi laporan.
     *
     * @return array<string, string>
     */
    private function pesanFotoDokumentasi(): array
    {
        return [
            'foto.array' => 'Daftar foto dokumentasi tidak valid.',
            'foto.max' => 'Maksimal :max foto dokumentasi yang dapat diunggah.',
            'foto.*.image' => 'Berkas harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ];
    }
}
