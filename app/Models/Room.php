<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $table = 'rooms';

    protected $primaryKey = 'id_ruangan';

    protected $fillable = [
        'id_gedung',
        'kode_ruangan',
        'nama_ruangan',
    ];

    /**
     * Relasi gedung tempat ruangan ini berada.
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'id_gedung', 'id_gedung');
    }

    /**
     * Relasi daftar perangkat yang terpasang di ruangan ini.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'id_ruangan', 'id_ruangan');
    }

    /**
     * Relasi daftar laporan kerusakan yang merujuk pada ruangan ini.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'id_ruangan', 'id_ruangan');
    }
}
