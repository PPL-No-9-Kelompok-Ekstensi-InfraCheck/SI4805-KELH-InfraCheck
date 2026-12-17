<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Validation\Rule;

class RoomRequest extends MasterDataRequest
{
    protected function moduleKey(): string
    {
        return 'rooms';
    }

    protected function normalizableFields(): array
    {
        return ['kode_ruangan', 'nama_ruangan'];
    }

    /**
     * Aturan validasi tambah dan ubah data ruangan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $extraCodeRules = [];
        $buildingId = $this->validatedBuildingId();

        if ($buildingId !== null) {
            $extraCodeRules[] = $this->uniqueForRouteModel('rooms', 'kode_ruangan', 'room', Room::class, 'id_ruangan')
                ->where(fn ($query) => $query->where('id_gedung', $buildingId));
        }

        return [
            'id_gedung' => ['bail', 'required', 'integer', Rule::exists('buildings', 'id_gedung')],
            'kode_ruangan' => $this->requiredTextRules(...$extraCodeRules),
            'nama_ruangan' => $this->requiredTextRules(),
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
            [
                'id_gedung.required' => 'Gedung wajib dipilih.',
                'id_gedung.integer' => 'Pilihan gedung tidak valid.',
                'id_gedung.exists' => 'Gedung yang dipilih tidak tersedia.',
            ],
            $this->textFieldMessages('kode_ruangan', 'Kode ruangan', 'Kode ruangan sudah digunakan pada gedung yang dipilih.'),
            $this->textFieldMessages('nama_ruangan', 'Nama ruangan'),
        );
    }

    /**
     * Mengambil nilai integer id_gedung bila valid untuk ruang lingkup validasi unik.
     */
    private function validatedBuildingId(): ?int
    {
        $buildingId = $this->input('id_gedung');

        if ((is_int($buildingId) || is_string($buildingId)) && filter_var($buildingId, FILTER_VALIDATE_INT) !== false) {
            return (int) $buildingId;
        }

        return null;
    }
}
