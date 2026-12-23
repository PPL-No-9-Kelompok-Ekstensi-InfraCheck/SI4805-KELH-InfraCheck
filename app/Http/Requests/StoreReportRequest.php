<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasReportValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    use HasReportValidation;

    /**
     * Menentukan apakah pengguna yang mengirim request boleh mengajukan laporan.
     * Pembuatan laporan hanya untuk pemegang hak akses Tambah Laporan.
     */
    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null && $pengguna->hasPermission('reports.create');
    }

    /**
     * Aturan validasi untuk pengajuan laporan kerusakan baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->aturanDasarLaporan();
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->pesanDasarLaporan();
    }
}
