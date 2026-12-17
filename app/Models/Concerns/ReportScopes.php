<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Scope query bersama untuk model Report.
 */
trait ReportScopes
{
    /**
     * Menyaring laporan berdasarkan pemilik (pelapor).
     */
    public function scopeMilikPelapor(Builder $query, int $idPelapor): Builder
    {
        return $query->where('id_pelapor', $idPelapor);
    }

    /**
     * Menyaring laporan berdasarkan nama status bila diisi.
     */
    public function scopeDenganStatus(Builder $query, ?string $namaStatus): Builder
    {
        $status = trim((string) $namaStatus);

        if ($status === '') {
            return $query;
        }

        return $query->whereHas('status', function (Builder $subQuery) use ($status) {
            $subQuery->where('nama_status', $status);
        });
    }

    /**
     * Menyaring laporan berdasarkan nama tingkat urgensi bila diisi.
     */
    public function scopeDenganUrgensi(Builder $query, ?string $namaUrgensi): Builder
    {
        $urgensi = trim((string) $namaUrgensi);

        if ($urgensi === '') {
            return $query;
        }

        return $query->whereHas('urgency', function (Builder $subQuery) use ($urgensi) {
            $subQuery->where('nama_urgensi', $urgensi);
        });
    }
}
