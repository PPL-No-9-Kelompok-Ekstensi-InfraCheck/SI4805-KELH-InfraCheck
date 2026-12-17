<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ReportProgressService
{
    /**
     * Memuat seluruh relasi yang dibutuhkan untuk tampilan detail laporan.
     */
    public function muatDetailLaporan(Report $laporan): void
    {
        $laporan->load([
            'device.deviceType',
            'device.room.building',
            'status',
            'urgency',
            'priority',
            'reporter',
            'verifier',
            'photos',
            'assignments.technician',
            'assignments.schedule',
            'assignments.progressUpdates',
            'statusHistories' => function (HasMany $query): void {
                $query->with(['status', 'changer']);
                $query->orderBy('waktu_perubahan');
            },
        ]);
    }

    /**
     * Mengambil penugasan terakhir sebagai sumber informasi teknisi dan progres.
     */
    public function ambilPenugasanTerbaru(Report $laporan): ?Assignment
    {
        $daftarPenugasan = $laporan->assignments;
        $terurut = $daftarPenugasan->sortByDesc('waktu_penugasan');

        return $terurut->first();
    }

    /**
     * Menyusun indikator tahapan, persentase, dan riwayat status laporan.
     *
     * @return array{persentase: int, tahapan: array<int, array<string, mixed>>, riwayat: Collection, statusPenutup: bool}
     */
    public function susunProgres(Report $laporan): array
    {
        $status = $laporan->status;
        $namaStatus = $status?->nama_status;
        $statusPenutup = in_array($namaStatus, ['Ditolak', 'Dibatalkan'], true);
        $indeksAktif = array_search($namaStatus, Report::TAHAPAN_STATUS, true);

        return [
            'persentase' => max(0, min(100, $laporan->persentase_progres)),
            'tahapan' => $this->susunTahapan($laporan, $indeksAktif),
            'riwayat' => $this->susunRiwayat($laporan),
            'statusPenutup' => $statusPenutup,
        ];
    }

    /**
     * Menyusun daftar riwayat status atau titik awal pengajuan jika belum tercatat.
     */
    private function susunRiwayat(Report $laporan): Collection
    {
        $riwayat = $laporan->statusHistories->values();

        if ($riwayat->isNotEmpty()) {
            return $riwayat;
        }

        return collect([(object) [
            'status' => $laporan->status,
            'changer' => null,
            'waktu_perubahan' => $laporan->waktu_laporan,
            'catatan_perubahan' => 'Laporan kerusakan diajukan melalui sistem.',
        ]]);
    }

    /**
     * Menyusun daftar tahapan status beserta status capaian dan catatan perubahannya.
     *
     * @return array<int, array<string, mixed>>
     */
    private function susunTahapan(Report $laporan, int|false $indeksAktif): array
    {
        $daftarRiwayat = $laporan->statusHistories;
        $tahapan = [];

        foreach (Report::TAHAPAN_STATUS as $indeks => $namaTahap) {
            $perubahan = $daftarRiwayat->first(function ($item) use ($namaTahap): bool {
                $statusItem = $item->status;

                return $statusItem?->nama_status === $namaTahap;
            });

            $tahapan[] = [
                'nama' => $namaTahap,
                'waktu' => $perubahan?->waktu_perubahan,
                'catatan' => $perubahan?->catatan_perubahan,
                'tercapai' => is_int($indeksAktif) && $indeks <= $indeksAktif,
                'aktif' => is_int($indeksAktif) && $indeks === $indeksAktif,
            ];
        }

        return $tahapan;
    }
}
