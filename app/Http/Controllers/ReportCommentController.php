<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Models\StatusHistory;
use App\Models\User;
use App\Support\ReportFeedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportCommentController extends Controller
{
    /**
     * Tampilkan formulir pemberian tanggapan penanganan (UC-20 / PBI 20).
     */
    public function create(Report $report): View|RedirectResponse
    {
        $user = auth()->user();
        $this->ensureCanRespond($report, $user);

        if (! $this->isFinished($report)) {
            return $this->redirectNotFinished();
        }

        // Relasi pendukung untuk ringkasan laporan dan teknisi.
        $report->load([
            'device.deviceType',
            'room.building',
            'status',
            'reporter',
            'latestAssignment.technician',
            'latestAssignment.progressUpdates.documents',
        ]);

        // Tanggapan yang sudah pernah dibuat pengguna untuk laporan ini (jika ada).
        $existingComment = $report->comments()
            ->where('id_pengguna', $user->id_pengguna)
            ->latest('waktu_tanggapan')
            ->first();

        return view('reports.tanggapan', [
            'report' => $report,
            'existingComment' => $existingComment,
        ]);
    }

    /**
     * Simpan tanggapan dan penilaian baru dari pelapor.
     */
    public function store(Request $request, Report $report): RedirectResponse
    {
        $user = auth()->user();
        $this->ensureCanRespond($report, $user);

        if (! $this->isFinished($report)) {
            return $this->redirectNotFinished();
        }

        $feedback = ReportFeedback::fromRequest($request);

        DB::transaction(function () use ($feedback, $report, $user) {
            Comment::kirim($user, $report, $feedback->isiTanggapan());

            // Belum sesuai: laporan dikembalikan ke Admin untuk verifikasi ulang.
            // Sudah sesuai: laporan tetap Selesai (ditutup).
            if (! $feedback->sudahSesuai) {
                $report->update(['id_status' => $this->statusId('Menunggu Verifikasi')]);
            }

            $this->recordHistory($report, $user, $feedback->catatanKirim());
        });

        return $this->redirectToForm($report, $feedback->pesanSukses());
    }

    /**
     * Perbarui tanggapan yang telah dikirim (PBI 20: memperbarui tanggapan).
     */
    public function update(Request $request, Report $report, Comment $comment): RedirectResponse
    {
        $user = auth()->user();
        $this->ensureOwnsComment($report, $comment, $user, 'Anda tidak memiliki hak untuk mengubah tanggapan ini.');

        $feedback = ReportFeedback::fromRequest($request);

        DB::transaction(function () use ($feedback, $comment, $report, $user) {
            $comment->update([
                'isi_tanggapan' => $feedback->isiTanggapan(),
                'waktu_tanggapan' => now(),
            ]);

            $this->recordHistory($report, $user, $feedback->catatanPerbarui());
        });

        return $this->redirectToForm($report, 'Tanggapan Anda berhasil diperbarui.');
    }

    /**
     * Hapus tanggapan yang telah dikirim (PBI 20: menghapus tanggapan).
     */
    public function destroy(Report $report, Comment $comment): RedirectResponse
    {
        $user = auth()->user();
        $this->ensureOwnsComment($report, $comment, $user, 'Anda tidak memiliki hak untuk menghapus tanggapan ini.');

        DB::transaction(function () use ($comment, $report, $user) {
            $comment->delete();

            $this->recordHistory($report, $user, 'Pelapor menghapus tanggapan penanganan yang sebelumnya diberikan.');
        });

        return $this->redirectToForm($report, 'Tanggapan berhasil dihapus.');
    }

    /**
     * Hanya pelapor pemilik laporan atau Admin yang boleh memberi tanggapan.
     */
    private function ensureCanRespond(Report $report, User $user): void
    {
        if ($report->id_pelapor !== $user->id_pengguna && ! $user->hasRole('Admin')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memberikan tanggapan pada laporan ini.');
        }
    }

    /**
     * Tanggapan hanya boleh diubah/dihapus oleh penulisnya, pada laporan yang sama.
     */
    private function ensureOwnsComment(Report $report, Comment $comment, User $user, string $pesan): void
    {
        if ($comment->id_pengguna !== $user->id_pengguna || $comment->id_laporan !== $report->id_laporan) {
            abort(403, $pesan);
        }
    }

    /**
     * Tanggapan hanya dapat diberikan pada laporan berstatus Selesai.
     */
    private function isFinished(Report $report): bool
    {
        return $report->status?->nama_status === 'Selesai';
    }

    private function redirectNotFinished(): RedirectResponse
    {
        return redirect()->route('dashboard')
            ->with('error', 'Tanggapan hanya dapat diberikan setelah laporan dinyatakan Selesai.');
    }

    private function redirectToForm(Report $report, string $pesan): RedirectResponse
    {
        return redirect()->route('reports.comments.create', $report)->with('success', $pesan);
    }

    private function statusId(string $namaStatus): int
    {
        return ReportStatus::where('nama_status', $namaStatus)->firstOrFail()->id_status;
    }

    /**
     * Catat riwayat status laporan (status saat ini) atas tindakan pelapor.
     */
    private function recordHistory(Report $report, User $user, string $catatan): void
    {
        StatusHistory::create([
            'id_laporan' => $report->id_laporan,
            'id_status' => $report->id_status,
            'id_pengubah' => $user->id_pengguna,
            'waktu_perubahan' => now(),
            'catatan_perubahan' => $catatan,
        ]);
    }
}
