<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class InfrastructureCategory extends Model
{
    protected $table = 'infrastructure_categories';

    protected $primaryKey = 'id_kategori';

    protected $fillable = [
        'nama_kategori',
    ];

    /**
     * Menentukan apakah kategori masih digunakan oleh minimal satu jenis perangkat.
     */
    public function hasDeviceTypes(): bool
    {
        return $this->deviceTypes()->exists();
    }

    /**
     * Relasi daftar jenis perangkat yang termasuk dalam kategori ini.
     */
    public function deviceTypes(): HasMany
    {
        return $this->hasMany(DeviceType::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Relasi seluruh perangkat teknologi yang berada di bawah kategori ini melalui jenis perangkat.
     */
    public function devices(): HasManyThrough
    {
        return $this->hasManyThrough(
            Device::class,
            DeviceType::class,
            'id_kategori',
            'id_jenis',
            'id_kategori',
            'id_jenis'
        );
    }
}
