<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Building;
use App\Models\InfrastructureCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Filter daftar laporan yang dipakai bersama oleh halaman pemantauan status
 * dan riwayat penanganan: gedung, kategori, status, periode, dan pencarian.
 */
trait FiltersReports
{
    /**
     * Validasi parameter filter laporan, ditambah aturan khusus halaman.
     *
     * @param  array<string, mixed>  $extraRules
     */
    protected function validateReportFilters(Request $request, array $extraRules = []): void
    {
        $request->validate(array_merge([
            'gedung' => ['nullable', 'integer', 'exists:buildings,id_gedung'],
            'kategori' => ['nullable', 'integer', 'exists:infrastructure_categories,id_kategori'],
            'status' => ['nullable', 'integer', 'exists:report_statuses,id_status'],
            'periode_mulai' => ['nullable', 'date'],
            'periode_selesai' => ['nullable', 'date'],
            'cari' => ['nullable', 'string', 'max:100'],
        ], $extraRules));

        if ($request->filled('periode_mulai') && $request->filled('periode_selesai')
            && $request->date('periode_selesai')->lt($request->date('periode_mulai'))) {
            throw ValidationException::withMessages([
                'periode_selesai' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }
    }

    /**
     * Terapkan filter gedung, kategori, periode, dan pencarian pada query laporan.
     * Filter status dan prioritas diterapkan oleh masing-masing halaman.
     */
    protected function applyReportFilters(Builder $query, Request $request): void
    {
        if ($request->filled('gedung')) {
            $query->whereHas('room', fn (Builder $roomQuery) => $roomQuery->where('id_gedung', $request->integer('gedung')));
        }

        if ($request->filled('kategori')) {
            $query->whereHas('device.deviceType', fn (Builder $typeQuery) => $typeQuery->where('id_kategori', $request->integer('kategori')));
        }

        $this->applyReportPeriod($query, $request);
        $this->applyReportSearch($query, trim((string) $request->input('cari')));
    }

    /**
     * Batasi waktu laporan sesuai periode (tanggal dibaca dalam zona Asia/Jakarta).
     */
    private function applyReportPeriod(Builder $query, Request $request): void
    {
        if ($request->filled('periode_mulai')) {
            $query->where(
                'waktu_laporan',
                '>=',
                Carbon::parse($request->input('periode_mulai'), 'Asia/Jakarta')->startOfDay()->utc()
            );
        }

        if ($request->filled('periode_selesai')) {
            $query->where(
                'waktu_laporan',
                '<=',
                Carbon::parse($request->input('periode_selesai'), 'Asia/Jakarta')->endOfDay()->utc()
            );
        }
    }

    /**
     * Cari berdasarkan nama perangkat atau nomor laporan (LP-YYYY-N atau angka).
     */
    private function applyReportSearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $query->where(function (Builder $searchQuery) use ($search) {
            $searchQuery->whereHas('device', fn (Builder $deviceQuery) => $deviceQuery->where('nama_perangkat', 'like', '%'.$search.'%'));

            if (preg_match('/^LP-\d{4}-(\d+)$/i', $search, $matches) === 1) {
                $searchQuery->orWhere('id_laporan', (int) $matches[1]);
            } elseif (ctype_digit($search)) {
                $searchQuery->orWhere('id_laporan', (int) $search);
            }
        });
    }

    /**
     * Nilai filter aktif yang dipertahankan pada form dan tautan.
     *
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    protected function reportFilterValues(Request $request, array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $values[$key] = $request->input($key);
        }

        return $values;
    }

    /**
     * Pilihan dropdown gedung dan kategori untuk form filter.
     *
     * @return array{buildings: \Illuminate\Support\Collection, categories: \Illuminate\Support\Collection}
     */
    protected function reportFilterOptions(): array
    {
        return [
            'buildings' => Building::orderBy('nama_gedung')->get(),
            'categories' => InfrastructureCategory::orderBy('nama_kategori')->get(),
        ];
    }
}
