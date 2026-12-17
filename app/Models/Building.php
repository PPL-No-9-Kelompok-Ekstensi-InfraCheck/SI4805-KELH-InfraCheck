<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Building extends Model
{
    protected $table = 'buildings';

    protected $primaryKey = 'id_gedung';

    protected $fillable = [
        'kode_gedung',
        'nama_gedung',
    ];

    /**
     * Relasi daftar ruangan yang berada pada gedung ini.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'id_gedung', 'id_gedung');
    }

    /**
     * Relasi seluruh perangkat yang terpasang di ruangan pada gedung ini.
     */
    public function devices(): HasManyThrough
    {
        return $this->hasManyThrough(
            Device::class,
            Room::class,
            'id_gedung',
            'id_ruangan',
            'id_gedung',
            'id_ruangan'
        );
    }
}
