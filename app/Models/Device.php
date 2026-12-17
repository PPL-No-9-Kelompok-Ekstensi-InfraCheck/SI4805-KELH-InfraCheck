<?php

namespace App\Models;

use App\Enums\Kondisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    protected $table = 'devices';

    protected $primaryKey = 'id_perangkat';

    protected $fillable = [
        'id_jenis',
        'id_ruangan',
        'kode_aset',
        'nama_perangkat',
        'kondisi',
    ];

    protected function casts(): array
    {
        return [
            'kondisi' => Kondisi::class,
        ];
    }

    /**
     * Label jenis perangkat untuk ditampilkan di daftar.
     */
    public function getJenisLabelAttribute(): string
    {
        return $this->deviceType?->nama_jenis ?? '-';
    }

    /**
     * Label kategori perangkat (opsional).
     */
    public function getKategoriLabelAttribute(): ?string
    {
        return $this->deviceType?->category?->nama_kategori;
    }

    /**
     * Label ruangan tempat perangkat berada.
     */
    public function getLokasiLabelAttribute(): string
    {
        return $this->room?->nama_ruangan ?? '-';
    }

    /**
     * Label gedung tempat perangkat berada (opsional).
     */
    public function getGedungLabelAttribute(): ?string
    {
        return $this->room?->building?->nama_gedung;
    }

    /**
     * Relasi jenis perangkat untuk perangkat ini.
     */
    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class, 'id_jenis', 'id_jenis');
    }

    /**
     * Relasi ruangan tempat perangkat ini berada.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'id_ruangan', 'id_ruangan');
    }

    /**
     * Relasi daftar laporan kerusakan yang merujuk perangkat ini.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'id_perangkat', 'id_perangkat');
    }
}
