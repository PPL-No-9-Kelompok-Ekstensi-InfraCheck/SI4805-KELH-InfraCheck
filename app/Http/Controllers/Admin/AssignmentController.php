<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RecordsStatusHistory;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssignmentController extends Controller
{
    use RecordsStatusHistory;

    /**
     * Relasi laporan yang dibutuhkan pada antarmuka penugasan.
     */
    private const RELASI_LAPORAN = [
        'device.deviceType.category',
        'room.building',
        'priority',
        'status',
        'reporter.role',
        'activeAssignment.technician',
    ];

    /**
     * Menampilkan antarmuka penugasan laporan kepada teknisi (PBI 15).
     */
    public function create(Request $request)
    {
        $verifiedReports = $this->daftarLaporanTerverifikasi();
        $selectedReport = $this->pilihLaporan($verifiedReports, $request->query('report_id'));
        $technicians = $this->daftarTeknisi($selectedReport);

        return view('admin.assignment.create', compact('selectedReport', 'technicians', 'verifiedReports'));
    }

    /**
     * Memproses penugasan laporan kepada teknisi terpilih.
     */
    public function store(Request $request, $id)
    {
        $request->validate([
            'id_teknisi' => 'required|exists:users,id_pengguna',
            'catatan_penugasan' => 'nullable|string|max:1000',
        ], [
            'id_teknisi.required' => 'Silakan pilih teknisi yang akan ditugaskan.',
            'id_teknisi.exists' => 'Teknisi yang dipilih tidak valid atau tidak terdaftar.',
        ]);

        $report = Report::findOrFail($id);
        $technician = $this->teknisiAktif($request->id_teknisi);
        $catatan = trim((string) $request->input('catatan_penugasan', ''));

        $this->simpanPenugasan($report, $technician, $catatan);

        return redirect()->route('admin.assignment.create', ['report_id' => $report->id_laporan])
            ->with('success', "Laporan {$report->nomor_laporan} berhasil ditugaskan kepada {$technician->nama}.");
    }

    /**
     * Laporan berstatus Diverifikasi atau Ditugaskan (untuk kemungkinan pengalihan tugas).
     */
    private function daftarLaporanTerverifikasi(): Collection
    {
        return Report::with(self::RELASI_LAPORAN)
            ->whereHas('status', function ($q) {
                $q->whereIn('nama_status', ['Diverifikasi', 'Ditugaskan']);
            })
            ->orderBy('waktu_verifikasi', 'desc')
            ->get();
    }

    /**
     * Menentukan laporan yang sedang dipilih pada panel penugasan.
     */
    private function pilihLaporan(Collection $verifiedReports, $reportId): ?Report
    {
        if ($reportId) {
            $selected = $verifiedReports->firstWhere('id_laporan', $reportId)
                ?? Report::with(self::RELASI_LAPORAN)->find($reportId);

            if ($selected) {
                return $selected;
            }
        }

        return $verifiedReports->isNotEmpty() ? $verifiedReports->first() : null;
    }

    /**
     * Seluruh teknisi aktif beserta jumlah tugas aktif, diurutkan sesuai kecocokan kategori.
     */
    private function daftarTeknisi(?Report $selectedReport): Collection
    {
        $technicians = User::whereHas('role', function ($q) {
            $q->where('nama_peran', 'Teknisi');
        })
            ->where('akun_aktif', true)
            ->withCount(['activeAssignments as active_tasks_count'])
            ->get();

        $categoryName = $selectedReport?->device?->deviceType?->category?->nama_kategori;

        if ($categoryName === null) {
            return $technicians;
        }

        $kategori = strtolower($categoryName);

        return $technicians->sortBy(function ($tech) use ($kategori) {
            $unit = strtolower($tech->unit ?? '');
            $match = $this->skorKecocokanKategori($kategori, $unit);

            return ($match * 1000) + $tech->active_tasks_count;
        })->values();
    }

    /**
     * Skor kecocokan kategori perangkat dengan unit teknisi (0 = cocok).
     */
    private function skorKecocokanKategori(string $kategori, string $unit): int
    {
        if (str_contains($kategori, 'jaringan') && str_contains($unit, 'jaringan')) {
            return 0;
        }

        if (str_contains($kategori, 'komputer') && str_contains($unit, 'komputer')) {
            return 0;
        }

        if (str_contains($kategori, 'audio') || str_contains($kategori, 'multimedia')) {
            if (str_contains($unit, 'audio') || str_contains($unit, 'presentasi')) {
                return 0;
            }
        }

        return 1;
    }

    /**
     * Teknisi aktif dengan peran Teknisi.
     */
    private function teknisiAktif($idTeknisi): User
    {
        return User::where('id_pengguna', $idTeknisi)
            ->whereHas('role', function ($q) {
                $q->where('nama_peran', 'Teknisi');
            })
            ->where('akun_aktif', true)
            ->firstOrFail();
    }

    /**
     * Menyimpan penugasan baru beserta pembaruan status dan riwayatnya.
     */
    private function simpanPenugasan(Report $report, User $technician, string $catatan): void
    {
        DB::transaction(function () use ($report, $technician, $catatan) {
            $assignedStatus = ReportStatus::firstOrCreate(['nama_status' => 'Ditugaskan']);

            // Aturan Bisnis: Hanya 1 penugasan aktif per laporan.
            // Jika ada penugasan aktif sebelumnya, tandai sebagai 'dialihkan'
            Assignment::where('id_laporan', $report->id_laporan)
                ->where('status_penugasan', 'aktif')
                ->update(['status_penugasan' => 'dialihkan']);

            Assignment::create([
                'id_laporan' => $report->id_laporan,
                'id_teknisi' => $technician->id_pengguna,
                'id_admin_penugas' => Auth::id(),
                'waktu_penugasan' => now(),
                'status_penugasan' => 'aktif',
            ]);

            $report->update([
                'id_status' => $assignedStatus->id_status,
            ]);

            $historyNote = "Ditugaskan ke {$technician->nama}";
            if ($catatan !== '') {
                $historyNote .= ', jadwal perbaikan: '.$catatan;
            }

            $this->catatRiwayatStatus($report, $assignedStatus, $historyNote);
        });
    }
}
