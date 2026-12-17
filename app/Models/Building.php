<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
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
     * Mengambil seluruh gedung secara terurut untuk pilihan dropdown dan filter.
     *
     * @return Collection<int, self>
     */
    public static function orderedList(): Collection
    {
        $query = static::query();
        $query->orderBy('kode_gedung');
        $query->orderBy('id_gedung');

        return $query->get();
    }

    /**
     * Memeriksa keberadaan gedung dengan kunci baris untuk serialisasi penulisan ruangan.
     */
    public static function existsLocked(int $buildingId): bool
    {
        $query = static::query();
        $query->lockForUpdate();

        return $query->whereKey($buildingId)->exists();
    }

    /**
     * Menentukan apakah gedung masih memiliki minimal satu ruangan.
     */
    public function hasRooms(): bool
    {
        return $this->rooms()->exists();
    }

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
