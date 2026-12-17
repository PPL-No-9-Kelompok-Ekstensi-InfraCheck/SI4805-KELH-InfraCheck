<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasReportValidation;
use App\Models\Report;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReportRequest extends FormRequest
{
    use HasReportValidation;

    /**
     * Hanya pelapor pemilik laporan yang diizinkan memperbarui informasi laporan.
     */
    public function authorize(): bool
    {
        $laporan = $this->route('laporan');
        $pengguna = $this->user();

        return $laporan instanceof Report
            && $pengguna !== null
            && (int) $laporan->id_pelapor === (int) $pengguna->getAuthIdentifier();
    }

    /**
     * Mengirim pesan penolakan akses yang sesuai saat pengguna bukan pemilik laporan.
     */
    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak berhak memperbarui laporan milik pengguna lain.');
    }

    /**
     * Aturan validasi pembaruan laporan kerusakan beserta daftar foto yang dihapus.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $laporan = $this->route('laporan');

        if ($laporan instanceof Report) {
            $laporan->loadMissing('status');

            if (! $laporan->dapatDiperbarui()) {
                return [];
            }
        }

        return array_merge($this->aturanDasarLaporan(), [
            'hapus_foto' => ['nullable', 'array'],
            'hapus_foto.*' => ['integer'],
        ]);
    }

    /**
     * Pesan validasi pembaruan laporan dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->pesanDasarLaporan(), [
            'hapus_foto.array' => 'Daftar foto yang akan dihapus tidak valid.',
            'hapus_foto.*.integer' => 'Identitas foto yang akan dihapus tidak valid.',
        ]);
    }
}
