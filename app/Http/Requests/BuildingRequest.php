<?php

namespace App\Http\Requests;

use App\Models\Building;

class BuildingRequest extends MasterDataRequest
{
    protected function moduleKey(): string
    {
        return 'buildings';
    }

    protected function normalizableFields(): array
    {
        return ['kode_gedung', 'nama_gedung'];
    }

    /**
     * Aturan validasi tambah dan ubah data gedung.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uniqueCode = $this->uniqueForRouteModel('buildings', 'kode_gedung', 'building', Building::class, 'id_gedung');

        return [
            'kode_gedung' => $this->requiredTextRules($uniqueCode),
            'nama_gedung' => $this->requiredTextRules(),
        ];
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(
            $this->textFieldMessages('kode_gedung', 'Kode gedung', 'Kode gedung sudah digunakan.'),
            $this->textFieldMessages('nama_gedung', 'Nama gedung'),
        );
    }
}
