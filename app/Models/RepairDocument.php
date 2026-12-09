<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairDocument extends Model
{
    /**
     * Jenis dokumentasi (sesuai proposal 4.3.5) beserta nama field formulirnya.
     *
     * @var array<string, string>
     */
    public const JENIS = [
        'Sebelum' => 'foto_sebelum',
        'Selama' => 'foto_selama',
        'Sesudah' => 'foto_sesudah',
    ];

    /**
     * Status laporan yang mengunci mutasi dokumentasi perbaikan.
     *
     * @var list<string>
     */
    public const STATUS_TERKUNCI = [
        'Selesai',
        'Ditolak',
        'Dibatalkan',
    ];

    /** Disk penyimpanan berkas dokumentasi (storage/app/public). */
    public const DISK = 'public';

    protected $table = 'repair_documents';

    protected $primaryKey = 'id_dokumentasi';

    protected $fillable = [
        'id_progres',
        'lokasi_berkas',
        'jenis_dokumentasi',
        'waktu_unggah',
    ];

    protected function casts(): array
    {
        return [
            'waktu_unggah' => 'datetime',
        ];
    }

    public function progress()
    {
        return $this->belongsTo(RepairProgress::class, 'id_progres', 'id_progres');
    }

    /**
     * Mengambil lokasi berkas dokumentasi sesuai rancangan Class Diagram 4.4.5.
     */
    public function ambilLokasiBerkas(): string
    {
        return (string) ($this->lokasi_berkas ?? '');
    }

    /**
     * URL publik untuk menampilkan foto dokumentasi secara aman terhadap nilai null.
     */
    public function getUrlAttribute(): string
    {
        $lokasi = $this->ambilLokasiBerkas();

        if ($lokasi === '') {
            return '';
        }

        if (str_starts_with($lokasi, 'http://') || str_starts_with($lokasi, 'https://')) {
            return $lokasi;
        }

        if (str_starts_with($lokasi, 'storage/')) {
            return asset($lokasi);
        }

        if (str_starts_with($lokasi, 'public/')) {
            return asset(substr($lokasi, 7));
        }

        return asset('storage/' . ltrim($lokasi, '/'));
    }
}
