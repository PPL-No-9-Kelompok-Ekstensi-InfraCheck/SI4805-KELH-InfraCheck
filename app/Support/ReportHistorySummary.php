<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Report;
use DateInterval;

/**
 * Ringkasan penanganan satu laporan untuk halaman detail riwayat penanganan.
 * Laporan harus sudah memuat relasi room.building, device.deviceType.category,
 * status, statusHistories (urut waktu), dan comments (urut waktu).
 */
class ReportHistorySummary
{
    /**
     * Status akhir yang membuat durasi penanganan dapat dihitung.
     *
     * @var list<string>
     */
    private const FINAL_STATUSES = ['Selesai', 'Ditolak', 'Dibatalkan'];

    /**
     * @return array{lokasi: string, kategori: string, durasi: ?DateInterval, penilaian: mixed}
     */
    public static function for(Report $report): array
    {
        return [
            'lokasi' => self::lokasi($report),
            'kategori' => self::kategori($report),
            'durasi' => self::durasi($report),
            'penilaian' => self::penilaian($report),
        ];
    }

    /**
     * "Gedung, Ruangan", atau string kosong bila laporan tidak memiliki ruangan.
     */
    private static function lokasi(Report $report): string
    {
        $room = $report->room;

        if (! $room) {
            return '';
        }

        return ($room->building?->nama_gedung ?? '').', '.$room->nama_ruangan;
    }

    /**
     * Kategori perangkat, atau nama jenis perangkat bila kategori tidak ada.
     */
    private static function kategori(Report $report): string
    {
        $deviceType = $report->device?->deviceType;

        return $deviceType?->category?->nama_kategori
            ?? $deviceType?->nama_jenis
            ?? '-';
    }

    /**
     * Selang waktu dari riwayat status pertama hingga terakhir,
     * hanya jika laporan sudah mencapai status akhir.
     */
    private static function durasi(Report $report): ?DateInterval
    {
        $histories = $report->statusHistories;
        $statusAkhir = in_array($report->status?->nama_status, self::FINAL_STATUSES, true);

        if (! $statusAkhir || $histories->count() < 2) {
            return null;
        }

        $awal = $histories->first()?->waktu_perubahan;
        $akhir = $histories->last()?->waktu_perubahan;

        return ($awal && $akhir) ? $awal->diff($akhir) : null;
    }

    /**
     * Rating dari komentar terbaru milik pelapor yang memiliki rating.
     */
    private static function penilaian(Report $report): mixed
    {
        return $report->comments
            ->filter(fn (Comment $komentar) => (int) $komentar->id_pengguna === (int) $report->id_pelapor
                && $komentar->rating !== null)
            ->last()
            ?->rating;
    }
}
