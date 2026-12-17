<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RecordsStatusHistory;
use App\Http\Controllers\Controller;
use App\Models\Priority;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PriorityController extends Controller
{
    use RecordsStatusHistory;

    /**
     * Status laporan yang masih boleh diberi prioritas penanganan.
     */
    private const STATUS_BOLEH_DIPRIORITASKAN = [
        'Diverifikasi',
        'Ditugaskan',
        'Sedang Dikerjakan',
    ];

    /**
     * Urutan pilihan prioritas dari dampak tertinggi ke terendah.
     */
    private const URUTAN_PRIORITAS = [
        'Mendesak' => 1,
        'Tinggi' => 2,
        'Sedang' => 3,
        'Rendah' => 4,
    ];

    /**
     * Menampilkan halaman penentuan prioritas penanganan laporan (PBI 14).
     */
    public function index(Request $request)
    {
        $verifiedReports = $this->daftarLaporanAktif();

        $withoutPriorityCount = $verifiedReports->whereNull('id_prioritas')->count();

        $selectedId = $request->query('selected', $request->query('id'));
        $selectedReport = null;

        if ($selectedId) {
            $selectedReport = $verifiedReports->firstWhere('id_laporan', (int) $selectedId);
        }

        if (! $selectedReport && $verifiedReports->isNotEmpty()) {
            $selectedReport = $verifiedReports->first();
        }

        $priorities = $this->daftarPrioritasTerurut();

        return view('admin.priority.index', compact(
            'verifiedReports',
            'withoutPriorityCount',
            'selectedReport',
            'priorities'
        ));
    }

    /**
     * Menyimpan atau memperbarui prioritas penanganan laporan yang sudah diverifikasi.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'id_prioritas' => ['required', 'integer', 'exists:priorities,id_prioritas'],
            'alasan_prioritas' => ['nullable', 'string', 'max:1000'],
        ], [
            'id_prioritas.required' => 'Silakan pilih tingkat prioritas penanganan.',
            'id_prioritas.exists' => 'Tingkat prioritas yang dipilih tidak valid.',
            'alasan_prioritas.max' => 'Alasan penentuan prioritas maksimal 1000 karakter.',
        ]);

        $report = Report::with(['status', 'device'])->findOrFail($id);

        if (! $this->bolehDitetapkanPrioritas($report)) {
            return redirect()->route('admin.priority.index')
                ->with('error', 'Prioritas hanya dapat ditetapkan untuk laporan yang sudah diverifikasi dan masih aktif.');
        }

        $priority = Priority::findOrFail($validated['id_prioritas']);
        $alasan = trim((string) ($validated['alasan_prioritas'] ?? ''));

        $this->simpanPrioritas($report, $priority, $alasan);

        $namaPerangkat = $report->device->nama_perangkat ?? 'Perangkat';

        return redirect()->route('admin.priority.index', ['selected' => $report->id_laporan])
            ->with('success', "Prioritas laporan {$report->nomor_laporan} ({$namaPerangkat}) berhasil ditetapkan menjadi {$priority->nama_prioritas}.");
    }

    /**
     * Laporan aktif yang siap diberi prioritas, yang belum diprioritaskan lebih dulu.
     */
    private function daftarLaporanAktif(): Collection
    {
        return Report::with(['reporter.role', 'device.deviceType', 'room.building', 'urgency', 'priority', 'status'])
            ->whereHas('status', function ($q) {
                $q->whereIn('nama_status', self::STATUS_BOLEH_DIPRIORITASKAN);
            })
            ->orderByRaw('CASE WHEN id_prioritas IS NULL THEN 0 ELSE 1 END ASC')
            ->orderByDesc('waktu_verifikasi')
            ->orderByDesc('waktu_laporan')
            ->get();
    }

    /**
     * Daftar prioritas terurut sesuai tingkat dampaknya.
     */
    private function daftarPrioritasTerurut(): Collection
    {
        return Priority::all()
            ->sortBy(fn (Priority $p) => self::URUTAN_PRIORITAS[$p->nama_prioritas] ?? 99)
            ->values();
    }

    /**
     * Laporan boleh diprioritaskan bila statusnya termasuk status aktif.
     */
    private function bolehDitetapkanPrioritas(Report $report): bool
    {
        return $report->status
            && in_array($report->status->nama_status, self::STATUS_BOLEH_DIPRIORITASKAN, true);
    }

    /**
     * Menyimpan prioritas laporan beserta catatan riwayat statusnya.
     */
    private function simpanPrioritas(Report $report, Priority $priority, string $alasan): void
    {
        DB::transaction(function () use ($report, $priority, $alasan) {
            $report->update([
                'id_prioritas' => $priority->id_prioritas,
            ]);

            $catatan = "Prioritas penanganan ditetapkan menjadi {$priority->nama_prioritas}.";
            if ($alasan !== '') {
                $catatan .= " Alasan: {$alasan}";
            }

            $this->catatRiwayatStatus($report, $report->status, $catatan);
        });
    }
}
