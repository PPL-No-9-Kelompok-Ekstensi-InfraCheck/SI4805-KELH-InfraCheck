<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltersReports;
use App\Models\Priority;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Support\ReportStatusPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ReportStatusController extends Controller
{
    use FiltersReports;

    private const PER_PAGE = 7;

    /**
     * Status yang tidak ditampilkan pada halaman pemantauan.
     *
     * @var list<string>
     */
    private const HIDDEN_STATUSES = ['Dibatalkan'];

    /**
     * Nama filter yang dipertahankan pada form dan tautan.
     *
     * @var list<string>
     */
    private const FILTER_KEYS = ['gedung', 'kategori', 'prioritas', 'status', 'periode_mulai', 'periode_selesai', 'cari'];

    /**
     * Menampilkan daftar laporan beserta ringkasan jumlah per status.
     */
    public function index(Request $request): View
    {
        $this->validateReportFilters($request, [
            'prioritas' => ['nullable', 'integer', 'exists:priorities,id_prioritas'],
        ]);

        $baseQuery = $this->baseQuery($request);
        $countQuery = $this->baseQuery($request, ignoreStatus: true);

        $counts = (clone $countQuery)
            ->reorder()
            ->selectRaw('id_status, COUNT(*) as total')
            ->groupBy('id_status')
            ->pluck('total', 'id_status');

        $reports = (clone $baseQuery)
            ->with([
                'device',
                'room.building',
                'status',
                'priority',
                'latestAssignment.technician',
            ])
            ->withMax('statusHistories', 'waktu_perubahan')
            ->orderByDesc('status_histories_max_waktu_perubahan')
            ->orderByDesc('id_laporan')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $statuses = ReportStatus::query()
            ->whereIn('nama_status', ReportStatusPresenter::ORDER)
            ->get()
            ->sortBy(fn (ReportStatus $status) => array_search($status->nama_status, ReportStatusPresenter::ORDER, true))
            ->values();

        return view('reports.status', [
            'reports' => $reports,
            'statuses' => $statuses,
            'counts' => $counts,
            ...$this->reportFilterOptions(),
            'priorities' => Priority::orderBy('id_prioritas')->get(),
            'filters' => $this->reportFilterValues($request, self::FILTER_KEYS),
        ]);
    }

    /**
     * Menampilkan detail ringkas satu laporan.
     */
    public function show(Report $report): View
    {
        if ($report->status?->nama_status === 'Dibatalkan') {
            abort(404);
        }

        $report->load([
            'reporter',
            'verifier',
            'device.deviceType',
            'room.building',
            'status',
            'urgency',
            'priority',
            'assignments.technician',
            'assignments.progressUpdates',
            'statusHistories' => fn ($query) => $query->with(['status', 'changer'])->orderBy('waktu_perubahan'),
            'photos',
            'comments' => fn ($query) => $query->with('user')->orderBy('waktu_tanggapan'),
        ]);

        return view('reports.show', compact('report'));
    }

    /**
     * Query dasar laporan yang ditampilkan pada halaman pemantauan,
     * sudah difilter sesuai pilihan pengguna.
     */
    private function baseQuery(Request $request, bool $ignoreStatus = false): Builder
    {
        $query = Report::query()
            ->whereHas('status', fn (Builder $statusQuery) => $statusQuery->whereNotIn('nama_status', self::HIDDEN_STATUSES));

        $this->applyReportFilters($query, $request);

        if ($request->filled('prioritas')) {
            $query->where('id_prioritas', $request->integer('prioritas'));
        }

        if (! $ignoreStatus && $request->filled('status')) {
            $query->where('id_status', $request->integer('status'));
        }

        return $query;
    }
}
