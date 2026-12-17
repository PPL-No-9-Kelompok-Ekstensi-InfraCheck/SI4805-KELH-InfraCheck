<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
     * Memeriksa apakah kode ruangan sudah terdaftar pada gedung tertentu.
     */
    public static function codeExistsInBuilding(int $buildingId, string $roomCode, ?int $ignoreRoomId = null): bool
    {
        $query = static::query();
        $query->where('id_gedung', $buildingId);
        $query->where('kode_ruangan', $roomCode);

        if ($ignoreRoomId !== null) {
            $query->whereKeyNot($ignoreRoomId);
        }

        return $query->exists();
    }

    /**
     * Menentukan apakah ruangan masih direferensikan oleh perangkat atau laporan.
     */
    public function hasReferences(): bool
    {
        return $this->devices()->exists() || $this->reports()->exists();
    }

    /**
     * Menyaring ruangan berdasarkan ID gedung bila diisi.
     */
    public function scopeForBuilding(Builder $query, ?int $buildingId): void
    {
        if ($buildingId !== null) {
            $query->where('id_gedung', $buildingId);
        }
    }

    /**
     * Menyaring ruangan berdasarkan pola LIKE pada kode/nama ruangan maupun gedung induk.
     */
    public function scopeMatchingPattern(Builder $query, string $pattern): void
    {
        $query->where(function (Builder $nested) use ($pattern): void {
            $nested->whereRaw("kode_ruangan LIKE ? ESCAPE '!'", [$pattern]);
            $nested->orWhereRaw("nama_ruangan LIKE ? ESCAPE '!'", [$pattern]);
            $nested->orWhereHas('building', function (Builder $buildingQuery) use ($pattern): void {
                $buildingQuery->whereRaw("kode_gedung LIKE ? ESCAPE '!'", [$pattern]);
                $buildingQuery->orWhereRaw("nama_gedung LIKE ? ESCAPE '!'", [$pattern]);
            });
        });
    }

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
