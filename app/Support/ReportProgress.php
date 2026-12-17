<?php

namespace App\Support;

use App\Models\Report;

/**
 * Perhitungan persentase progres laporan berdasarkan status dan progres teknisi.
 */
class ReportProgress
{
    /**
     * Persentase untuk setiap tahapan status, berurutan sesuai Report::TAHAPAN_STATUS.
     */
    private const PERSENTASE_TAHAPAN = [10, 30, 50, 70, 90, 100];

    /**
     * Persentase progres laporan berdasarkan statusnya (tanpa data progres teknisi).
     */
    public static function berdasarkanStatus(Report $report): int
    {
        $indeks = array_search($report->status?->nama_status, Report::TAHAPAN_STATUS, true);

        if ($indeks === false) {
            return 0;
        }

        return self::PERSENTASE_TAHAPAN[$indeks];
    }

    /**
     * Persentase progres laporan, memakai progres teknisi terakhir bila tersedia.
     */
    public static function berdasarkanProgres(Report $report): int
    {
        $statusPenutup = in_array($report->status?->nama_status, ['Ditolak', 'Dibatalkan'], true);

        if ($statusPenutup) {
            return 0;
        }

        $penugasan = $report->assignments->sortByDesc('waktu_penugasan')->first();
        $progresTerakhir = $penugasan?->progressUpdates->first();

        if ($progresTerakhir !== null) {
            return max(0, min(100, (int) $progresTerakhir->persentase));
        }

        return self::berdasarkanStatus($report);
    }
}
