<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\UrgencyLevel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReportQueryService
{
    /**
     * Mengambil daftar laporan milik pelapor dengan filter status, urgensi, dan kata kunci.
     */
    public function daftarUntukPelapor(
        int $idPelapor,
        string $filterStatus,
        string $filterUrgensi,
        string $kataKunci,
    ): LengthAwarePaginator {
        $query = Report::query();
        $query->with(['device.room.building', 'status', 'urgency', 'assignments.progressUpdates']);
        $query->milikPelapor($idPelapor);
        $query->denganStatus($filterStatus);
        $query->denganUrgensi($filterUrgensi);

        if ($kataKunci !== '') {
            $this->terapkanPencarian($query, $kataKunci);
        }

        $query->orderByDesc('waktu_laporan');
        $query->orderByDesc('id_laporan');

        $hasil = $query->paginate(10);

        return $hasil->withQueryString();
    }

    /**
     * Menghitung ringkasan jumlah laporan milik pelapor (tidak terpengaruh filter).
     *
     * @return array{total: int, aktif: int, selesai: int, ditolak: int}
     */
    public function ringkasanUntukPelapor(int $idPelapor): array
    {
        $query = Report::query();
        $query->with('status');
        $query->milikPelapor($idPelapor);
        $seluruhLaporan = $query->get();

        $aktif = 0;
        $selesai = 0;
        $ditolak = 0;

        foreach ($seluruhLaporan as $item) {
            $status = $item->status;
            $namaStatus = $status?->nama_status;

            if (in_array($namaStatus, Report::STATUS_AKTIF, true)) {
                $aktif++;
            } elseif ($namaStatus === 'Selesai') {
                $selesai++;
            } elseif (in_array($namaStatus, ['Ditolak', 'Dibatalkan'], true)) {
                $ditolak++;
            }
        }

        return [
            'total' => $seluruhLaporan->count(),
            'aktif' => $aktif,
            'selesai' => $selesai,
            'ditolak' => $ditolak,
        ];
    }

    /**
     * Mencari laporan aktif (belum selesai) pada sebuah perangkat.
     */
    public function cariLaporanAktif(int $idPerangkat, ?int $kecualikanIdLaporan = null): ?Report
    {
        $query = Report::query();
        $query->with('status');
        $query->where('id_perangkat', $idPerangkat);

        if ($kecualikanIdLaporan !== null) {
            $query->where('id_laporan', '!=', $kecualikanIdLaporan);
        }

        $query->whereHas('status', function (Builder $statusQuery): void {
            $statusQuery->whereIn('nama_status', Report::STATUS_AKTIF);
        });

        return $query->first();
    }

    /**
     * Mengambil data dropdown perangkat dan tingkat urgensi untuk formulir laporan.
     *
     * @return array{devices: \Illuminate\Database\Eloquent\Collection, urgensiLevels: \Illuminate\Database\Eloquent\Collection}
     */
    public function ambilOpsiFormulir(): array
    {
        $queryPerangkat = Device::query();
        $queryPerangkat->with(['deviceType', 'room.building']);
        $queryPerangkat->orderBy('nama_perangkat');

        $queryUrgensi = UrgencyLevel::query();
        $queryUrgensi->orderBy('id_urgensi');

        return [
            'devices' => $queryPerangkat->get(),
            'urgensiLevels' => $queryUrgensi->get(),
        ];
    }

    /**
     * Mengambil opsi filter status dan tingkat urgensi untuk halaman daftar laporan.
     *
     * @return array{daftarStatus: \Illuminate\Database\Eloquent\Collection, daftarUrgensi: \Illuminate\Database\Eloquent\Collection}
     */
    public function ambilOpsiFilter(): array
    {
        $queryStatus = ReportStatus::query();
        $queryStatus->orderBy('id_status');

        $queryUrgensi = UrgencyLevel::query();
        $queryUrgensi->orderBy('id_urgensi');

        return [
            'daftarStatus' => $queryStatus->get(),
            'daftarUrgensi' => $queryUrgensi->get(),
        ];
    }

    /**
     * Menerapkan filter pencarian berdasarkan deskripsi, perangkat, kode aset, nomor laporan, atau ID.
     */
    private function terapkanPencarian(Builder $query, string $kataKunci): void
    {
        $pola = '%' . $kataKunci . '%';

        $query->where(function (Builder $subQuery) use ($pola, $kataKunci): void {
            $subQuery->where('deskripsi_kerusakan', 'like', $pola);
            $subQuery->orWhereHas('device', function (Builder $perangkatQuery) use ($pola): void {
                $perangkatQuery->where('nama_perangkat', 'like', $pola);
                $perangkatQuery->orWhere('kode_aset', 'like', $pola);
            });

            $this->cocokkanNomorAtauId($subQuery, $kataKunci);
        });
    }

    /**
     * Mendukung pencarian nomor laporan lengkap (mis. LP-2026-0012) maupun angka ID.
     */
    private function cocokkanNomorAtauId(Builder $subQuery, string $kataKunci): void
    {
        if (preg_match('/^LP-\d{4}-(\d+)$/i', $kataKunci, $cocok) === 1) {
            $subQuery->orWhere('id_laporan', (int) $cocok[1]);

            return;
        }

        if (ctype_digit($kataKunci)) {
            $subQuery->orWhere('id_laporan', (int) $kataKunci);
        }
    }
}
