<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RecordsStatusHistory;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\ReportStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VerificationController extends Controller
{
    use RecordsStatusHistory;

    /**
     * Relasi laporan yang ditampilkan pada antarmuka verifikasi.
     */
    private const RELASI_LAPORAN = [
        'reporter.role',
        'device.deviceType',
        'room.building',
        'photos',
        'status',
    ];

    /**
     * Menampilkan antarmuka verifikasi laporan kerusakan (PBI 13).
     */
    public function index(Request $request)
    {
        // Ambil seluruh laporan dengan status Menunggu Verifikasi / Diajukan
        $pendingReports = Report::with(self::RELASI_LAPORAN)
            ->whereHas('status', function ($q) {
                $q->whereIn('nama_status', ['Menunggu Verifikasi', 'Diajukan']);
            })
            ->orderBy('waktu_laporan', 'desc')
            ->get();

        $pendingCount = $pendingReports->count();
        $selectedReport = $this->pilihLaporan($pendingReports, $request->query('selected'));

        return view('admin.verification.index', compact('pendingReports', 'pendingCount', 'selectedReport'));
    }

    /**
     * Memverifikasi laporan kerusakan dan mengubah status menjadi 'Diverifikasi'.
     */
    public function verify(Request $request, $id)
    {
        $report = Report::findOrFail($id);
        $verifiedStatus = ReportStatus::firstOrCreate(['nama_status' => 'Diverifikasi']);
        $catatan = $request->input('catatan_verifikasi');
        $catatanDiisi = $request->filled('catatan_verifikasi');

        DB::transaction(function () use ($report, $verifiedStatus, $catatan, $catatanDiisi) {
            $this->tetapkanStatusVerifikasi($report, $verifiedStatus, $catatan);

            $this->catatRiwayatStatus(
                $report,
                $verifiedStatus,
                $catatanDiisi
                    ? 'Laporan diverifikasi oleh admin. Catatan: '.$catatan
                    : 'Laporan telah diverifikasi oleh admin.'
            );
        });

        return redirect()->route('admin.verification.index')
            ->with('success', "Laporan {$report->nomor_laporan} ({$report->device->nama_perangkat}) berhasil diverifikasi.");
    }

    /**
     * Menolak laporan kerusakan dan mengubah status menjadi 'Ditolak'.
     * Alasan penolakan bersifat WAJIB diisi.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'catatan_verifikasi' => 'required|string|min:5',
        ], [
            'catatan_verifikasi.required' => 'Catatan verifikasi / alasan penolakan wajib diisi jika laporan ditolak.',
            'catatan_verifikasi.min' => 'Alasan penolakan minimal harus 5 karakter.',
        ]);

        $report = Report::findOrFail($id);
        $rejectedStatus = ReportStatus::firstOrCreate(['nama_status' => 'Ditolak']);

        DB::transaction(function () use ($report, $rejectedStatus, $request) {
            $this->tetapkanStatusVerifikasi($report, $rejectedStatus, $request->catatan_verifikasi);
            $this->catatRiwayatStatus($report, $rejectedStatus, 'Laporan ditolak. Alasan: '.$request->catatan_verifikasi);
        });

        return redirect()->route('admin.verification.index')
            ->with('success', "Laporan {$report->nomor_laporan} telah ditolak dengan alasan yang tercatat.");
    }

    /**
     * Menentukan laporan yang sedang dipilih pada panel verifikasi.
     */
    private function pilihLaporan($pendingReports, $selectedId): ?Report
    {
        if ($selectedId) {
            $selected = $pendingReports->firstWhere('id_laporan', $selectedId)
                ?? Report::with(self::RELASI_LAPORAN)->find($selectedId);

            if ($selected) {
                return $selected;
            }
        }

        return $pendingReports->isNotEmpty() ? $pendingReports->first() : null;
    }

    /**
     * Memperbarui kolom status dan catatan verifikasi laporan.
     */
    private function tetapkanStatusVerifikasi(Report $report, ReportStatus $status, mixed $catatan): void
    {
        $report->update([
            'id_status' => $status->id_status,
            'id_admin_verifikator' => Auth::id(),
            'waktu_verifikasi' => now(),
            'catatan_verifikasi' => $catatan,
        ]);
    }
}
