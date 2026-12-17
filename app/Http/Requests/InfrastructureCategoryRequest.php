<?php

namespace App\Http\Requests;

use App\Models\InfrastructureCategory;

class InfrastructureCategoryRequest extends MasterDataRequest
{
    protected function moduleKey(): string
    {
        return 'categories';
    }

    protected function normalizableFields(): array
    {
        return ['nama_kategori'];
    }

    /**
     * Aturan validasi tambah dan ubah kategori infrastruktur.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uniqueName = $this->uniqueForRouteModel(
            'infrastructure_categories',
            'nama_kategori',
            'category',
            InfrastructureCategory::class,
            'id_kategori'
        );

        return [
            'nama_kategori' => $this->requiredTextRules($uniqueName),
        ];
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->textFieldMessages('nama_kategori', 'Nama kategori', 'Nama kategori sudah digunakan.');
    }
}
