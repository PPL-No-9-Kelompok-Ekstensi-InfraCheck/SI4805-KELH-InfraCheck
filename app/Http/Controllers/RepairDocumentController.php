<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReplaceRepairDocumentRequest;
use App\Http\Requests\StoreRepairDocumentRequest;
use App\Models\Assignment;
use App\Models\RepairDocument;
use App\Models\ReportStatus;
use App\Models\StatusHistory;
use App\Policies\RepairDocumentPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RepairDocumentController extends Controller
{
    /**
     * Menampilkan daftar penugasan untuk pengelolaan / pemantauan dokumentasi hasil perbaikan.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        if (! $user->hasPermission('repair-documents.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat dokumentasi perbaikan.');
        }

        $search = trim((string) $request->query('q', ''));
        $kelengkapan = (string) $request->query('kelengkapan', 'semua');
        if (! in_array($kelengkapan, ['semua', 'lengkap', 'belum_lengkap'], true)) {
            $kelengkapan = 'semua';
        }

        $assignments = Assignment::query()
            ->with([
                'report.device',
                'report.room.building',
                'report.status',
                'technician',
                'progressUpdates' => fn ($q) => $q->with('documents'),
            ])
            ->when($user->hasRole('Teknisi'), function ($query) use ($user) {
                $query->where('id_teknisi', $user->id_pengguna);
            })
            ->when($user->hasRole('Pelapor'), function ($query) use ($user) {
                $query->whereHas('report', fn ($q) => $q->where('id_pelapor', $user->id_pengguna));
            })
            ->when($search !== '', function ($query) use ($search) {
                $reportId = null;
                if (preg_match('/^(?:LP-\d{4}-)?0*(\d+)$/i', $search, $matches)) {
                    $reportId = (int) $matches[1];
                }

                $query->whereHas('report', function ($reportQuery) use ($search, $reportId) {
                    $reportQuery->where(function ($inner) use ($search, $reportId) {
                        if ($reportId !== null) {
                            $inner->orWhere('id_laporan', $reportId);
                        }

                        $inner->orWhereHas('device', function ($deviceQuery) use ($search) {
                            $deviceQuery->where('nama_perangkat', 'like', "%{$search}%")
                                ->orWhere('kode_aset', 'like', "%{$search}%");
                        })->orWhereHas('room', function ($roomQuery) use ($search) {
                            $roomQuery->where('nama_ruangan', 'like', "%{$search}%")
                                ->orWhereHas('building', fn ($b) => $b->where('nama_gedung', 'like', "%{$search}%"));
                        });
                    });
                });
            })
            ->when($kelengkapan === 'lengkap', function ($query) {
                $query->whereHas('progressUpdates.documents', fn ($q) => $q->where('jenis_dokumentasi', 'Sebelum'))
                    ->whereHas('progressUpdates.documents', fn ($q) => $q->where('jenis_dokumentasi', 'Sesudah'));
            })
            ->when($kelengkapan === 'belum_lengkap', function ($query) {
                $query->where(function ($inner) {
                    $inner->whereDoesntHave('progressUpdates.documents', fn ($q) => $q->where('jenis_dokumentasi', 'Sebelum'))
                        ->orWhereDoesntHave('progressUpdates.documents', fn ($q) => $q->where('jenis_dokumentasi', 'Sesudah'));
                });
            })
            ->orderByDesc('waktu_penugasan')
            ->paginate(15)
            ->withQueryString();

        return view('documents.index', compact('assignments', 'search', 'kelengkapan'));
    }

    /**
     * Menampilkan halaman formulir dokumentasi hasil perbaikan untuk suatu penugasan.
     * Sesuai dengan Mockup 4.5.20.
     */
    public function create(Assignment $assignment): View
    {
        Gate::authorize('viewAssignment', [RepairDocument::class, $assignment]);

        $assignment->load([
            'report.device',
            'report.room.building',
            'report.status',
            'report.urgency',
            'report.priority',
            'technician',
            'schedule',
            'progressUpdates' => fn ($q) => $q->with('documents')->orderBy('waktu_progres', 'desc'),
        ]);

        $canManage = Gate::allows('upload', [RepairDocument::class, $assignment]);
        $isLocked = RepairDocumentPolicy::isTerkunci($assignment);
        $isInactiveAssignment = strtolower((string) $assignment->status_penugasan) !== 'aktif';

        // Kumpulkan seluruh dokumen dari relasi progressUpdates yang sudah di-load (hindari query ganda & N+1 policy)
        $existingDocuments = $assignment->progressUpdates
            ->flatMap(function ($progress) use ($assignment) {
                $progress->setRelation('assignment', $assignment);

                return $progress->documents->each(function (RepairDocument $doc) use ($progress) {
                    $doc->setRelation('progress', $progress);
                });
            })
            ->sortBy('waktu_unggah')
            ->groupBy('jenis_dokumentasi');

        return view('documents.create', compact(
            'assignment',
            'canManage',
            'isLocked',
            'isInactiveAssignment',
            'existingDocuments'
        ));
    }

    /**
     * Menyimpan unggahan dokumentasi perbaikan dan memperbarui progres/status laporan.
     */
    public function store(StoreRepairDocumentRequest $request, Assignment $assignment): RedirectResponse
    {
        $validated = $request->validated();
        $tandaiSelesai = $request->boolean('tandai_selesai');
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $assignment, $validated, $tandaiSelesai, &$storedPaths) {
                $progress = $assignment->progressUpdates()->create([
                    'persentase' => $this->tentukanPersentase($assignment, $tandaiSelesai),
                    'catatan_progres' => $this->susunCatatanProgres($validated),
                    'waktu_progres' => now(),
                ]);

                $this->simpanFotoDokumentasi($request, $progress->id_progres, $storedPaths);

                if ($tandaiSelesai) {
                    $this->tandaiPerbaikanSelesai($assignment, $validated['kondisi_perangkat'] ?? null);
                }
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->hapusBerkasJikaAda($path);
            }

            throw $e;
        }

        $pesan = $tandaiSelesai
            ? 'Dokumentasi perbaikan berhasil disimpan dan pekerjaan ditandai selesai (menunggu validasi).'
            : 'Dokumentasi perbaikan berhasil disimpan.';

        return redirect()
            ->route('documents.create', $assignment)
            ->with('success', $pesan);
    }

    /**
     * Persentase progres: 100 bila ditandai selesai, selain itu mempertahankan progres terakhir.
     */
    private function tentukanPersentase(Assignment $assignment, bool $tandaiSelesai): int
    {
        if ($tandaiSelesai) {
            return 100;
        }

        return (int) ($assignment->latestProgress?->persentase ?? 0);
    }

    /**
     * Menyusun catatan progres gabungan tindakan & suku cadang (tanpa migrasi tabel).
     */
    private function susunCatatanProgres(array $validated): string
    {
        $bagian = [];

        if (! empty($validated['tindakan'])) {
            $bagian[] = 'Tindakan: ' . trim($validated['tindakan']);
        }
        if (! empty($validated['suku_cadang'])) {
            $bagian[] = 'Suku cadang: ' . trim($validated['suku_cadang']);
        }

        return ! empty($bagian)
            ? implode("\n", $bagian)
            : 'Unggah dokumentasi hasil perbaikan.';
    }

    /**
     * Menyimpan foto ke storage dan mencatatnya di repair_documents.
     * Path yang tersimpan dicatat ke $storedPaths agar bisa dibersihkan bila transaksi gagal.
     */
    private function simpanFotoDokumentasi(StoreRepairDocumentRequest $request, int $idProgres, array &$storedPaths): void
    {
        foreach (RepairDocument::JENIS as $jenis => $inputName) {
            if (! $request->hasFile($inputName)) {
                continue;
            }

            foreach ((array) $request->file($inputName) as $file) {
                $path = $file->store('repair-documents', RepairDocument::DISK);
                $storedPaths[] = $path;

                RepairDocument::create([
                    'id_progres' => $idProgres,
                    'lokasi_berkas' => $path,
                    'jenis_dokumentasi' => $jenis,
                    'waktu_unggah' => now(),
                ]);
            }
        }
    }

    /**
     * Memperbarui kondisi perangkat dan mengubah status laporan menjadi 'Menunggu Validasi'.
     */
    private function tandaiPerbaikanSelesai(Assignment $assignment, ?string $kondisiPerangkat): void
    {
        $report = $assignment->report;

        if (! $report) {
            return;
        }

        if (! empty($kondisiPerangkat) && $report->device) {
            $report->device->update(['kondisi' => $kondisiPerangkat]);
        }

        $newStatus = ReportStatus::firstOrCreate(['nama_status' => 'Menunggu Validasi']);

        if ($report->id_status === $newStatus->id_status) {
            return;
        }

        $report->update(['id_status' => $newStatus->id_status]);

        StatusHistory::create([
            'id_laporan' => $report->id_laporan,
            'id_status' => $newStatus->id_status,
            'id_pengubah' => Auth::id(),
            'waktu_perubahan' => now(),
            'catatan_perubahan' => 'Perbaikan ditandai selesai oleh teknisi (progres 100%). Menunggu validasi admin.',
        ]);
    }

    /**
     * Menghapus berkas dari disk dokumentasi bila berkasnya ada.
     */
    private function hapusBerkasJikaAda(string $path): void
    {
        if ($path !== '' && Storage::disk(RepairDocument::DISK)->exists($path)) {
            Storage::disk(RepairDocument::DISK)->delete($path);
        }
    }

    /**
     * Mengganti berkas dokumentasi yang salah dengan berkas baru.
     */
    public function update(ReplaceRepairDocumentRequest $request, RepairDocument $document): RedirectResponse
    {
        $assignment = $document->progress->assignment;
        $oldPath = $document->ambilLokasiBerkas();

        // Simpan berkas baru terlebih dahulu sebelum menghapus berkas lama
        $newPath = $request->file('berkas')->store('repair-documents', RepairDocument::DISK);

        try {
            $document->update([
                'lokasi_berkas' => $newPath,
                'waktu_unggah' => now(),
            ]);
        } catch (\Throwable $e) {
            $this->hapusBerkasJikaAda($newPath);

            throw $e;
        }

        // Hapus berkas lama hanya setelah pembaruan basis data berhasil
        if ($oldPath !== $newPath) {
            $this->hapusBerkasJikaAda($oldPath);
        }

        return redirect()
            ->route('documents.create', $assignment)
            ->with('success', 'Berkas dokumentasi berhasil diperbarui.');
    }

    /**
     * Menghapus berkas dokumentasi.
     */
    public function destroy(RepairDocument $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $assignment = $document->progress->assignment;
        $oldPath = $document->ambilLokasiBerkas();

        // Hapus baris basis data terlebih dahulu sebelum menghapus berkas fisik
        $document->delete();

        $this->hapusBerkasJikaAda($oldPath);

        return redirect()
            ->route('documents.create', $assignment)
            ->with('success', 'Dokumentasi perbaikan berhasil dihapus.');
    }
}
