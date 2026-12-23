<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltersReports;
use App\Models\Device;
use App\Models\Report;
use App\Models\ReportStatus;
use App\Support\ReportHistorySummary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportHistoryController extends Controller
{
    use FiltersReports;

    private const PER_PAGE = 10;

    /**
     * Rentang bulan riwayat kerusakan perangkat yang dihitung.
     */
    private const DEVICE_HISTORY_MONTHS = 12;

    /**
     * Nama filter yang dipertahankan pada form dan tautan.
     *
     * @var list<string>
     */
    private const FILTER_KEYS = ['gedung', 'kategori', 'status', 'periode_mulai', 'periode_selesai', 'cari'];

    /**
     * Halaman daftar riwayat penanganan (tab Per Laporan & Per Perangkat).
     */
    public function index(Request $request): View
    {
        $this->validateReportFilters($request, [
            'tab' => ['nullable', 'in:laporan,perangkat'],
        ]);

        $user = Auth::user();

        if ($request->input('tab', 'laporan') === 'perangkat') {
            return $this->indexPerPerangkat($request, $user);
        }

        return $this->indexPerLaporan($request, $user);
    }

    /**
     * Halaman detail riwayat penanganan satu laporan (timeline).
     */
    public function show(Report $report): View
    {
        $user = Auth::user();
        $this->authorizeAccess($user, $report);

        $report->load([
            'reporter',
            'verifier',
            'device.deviceType.category',
            'device.room.building',
            'room.building',
            'status',
            'urgency',
            'priority',
            'photos',
            'assignments.technician',
            'assignments.progressUpdates',
            'statusHistories' => fn ($query) => $query->with(['status', 'changer'])->orderBy('waktu_perubahan'),
            'comments' => fn ($query) => $query->with('user')->orderBy('waktu_tanggapan'),
        ]);

        return view('histories.show', [
            'report' => $report,
            'ringkasan' => ReportHistorySummary::for($report),
            'riwayatPerangkat' => $this->riwayatPerangkat($report, $user),
        ]);
    }

    /**
     * Tab "Per Laporan": daftar laporan yang memiliki riwayat status.
     */
    private function indexPerLaporan(Request $request, $user): View
    {
        $query = $this->baseQuery($user);

        $this->applyReportFilters($query, $request);

        if ($request->filled('status')) {
            $query->where('id_status', $request->integer('status'));
        }

        $reports = $query
            ->with([
                'device.deviceType',
                'room.building',
                'status',
                'priority',
                'reporter',
                'latestAssignment.technician',
            ])
            ->withCount('statusHistories')
            ->withMax('statusHistories', 'waktu_perubahan')
            ->orderByDesc('status_histories_max_waktu_perubahan')
            ->orderByDesc('id_laporan')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return $this->indexView($request, 'laporan', [
            'reports' => $reports,
            'statuses' => ReportStatus::orderBy('id_status')->get(),
        ]);
    }

    /**
     * Tab "Per Perangkat": daftar perangkat yang pernah dilaporkan.
     */
    private function indexPerPerangkat(Request $request, $user): View
    {
        $devices = $this->deviceQuery($request, $user)
            ->with(['reports' => function ($reportQuery) use ($user) {
                $this->applyRoleScope($reportQuery, $user);
                $reportQuery->orderByDesc('waktu_laporan')->orderByDesc('id_laporan');
            }])
            ->withCount(['reports' => function (Builder $reportQuery) use ($user) {
                $this->applyRoleScope($reportQuery, $user);
                $reportQuery->where('waktu_laporan', '>=', now()->subMonths(self::DEVICE_HISTORY_MONTHS));
            }])
            ->orderByDesc('reports_count')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return $this->indexView($request, 'perangkat', [
            'devices' => $devices,
            'statuses' => collect(),
        ]);
    }

    /**
     * Query perangkat yang pernah dilaporkan (sesuai hak akses), sudah difilter
     * berdasarkan kategori, gedung, dan pencarian nama/kode aset.
     */
    private function deviceQuery(Request $request, $user): Builder
    {
        $query = Device::query()
            ->whereHas('reports', fn (Builder $reportQuery) => $this->applyRoleScope($reportQuery, $user))
            ->with(['deviceType.category', 'room.building']);

        if ($request->filled('kategori')) {
            $query->whereHas('deviceType', fn (Builder $typeQuery) => $typeQuery->where('id_kategori', $request->integer('kategori')));
        }

        if ($request->filled('gedung')) {
            $query->whereHas('room', fn (Builder $roomQuery) => $roomQuery->where('id_gedung', $request->integer('gedung')));
        }

        $search = trim((string) $request->input('cari'));
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery->where('nama_perangkat', 'like', '%'.$search.'%')
                    ->orWhere('kode_aset', 'like', '%'.$search.'%');
            });
        }

        return $query;
    }

    /**
     * View daftar riwayat beserta data filter yang dipakai kedua tab.
     *
     * @param  array<string, mixed>  $data
     */
    private function indexView(Request $request, string $tab, array $data): View
    {
        return view('histories.index', [
            'tab' => $tab,
            ...$data,
            ...$this->reportFilterOptions(),
            'filters' => $this->reportFilterValues($request, self::FILTER_KEYS),
        ]);
    }

    /**
     * Query dasar laporan yang sudah difilter sesuai role pengguna.
     */
    private function baseQuery($user): Builder
    {
        $query = Report::query();
        $this->applyRoleScope($query, $user);

        return $query;
    }

    /**
     * Menerapkan batasan akses berdasarkan role pengguna.
     */
    private function applyRoleScope(Builder|Relation $query, $user): void
    {
        if ($user->hasRole(['Admin', 'Pimpinan'])) {
            return; // Lihat semua
        }

        if ($user->hasRole('Teknisi')) {
            $query->whereHas('assignments', fn (Builder $assignmentQuery) => $assignmentQuery->where('id_teknisi', $user->id_pengguna));

            return;
        }

        // Pelapor: hanya miliknya
        $query->where('id_pelapor', $user->id_pengguna);
    }

    /**
     * Memastikan pengguna berhak melihat laporan ini.
     */
    private function authorizeAccess($user, Report $report): void
    {
        if ($user->hasRole(['Admin', 'Pimpinan'])) {
            return;
        }

        $berhak = $user->hasRole('Teknisi')
            ? $report->assignments()->where('id_teknisi', $user->id_pengguna)->exists()
            : (int) $report->id_pelapor === (int) $user->id_pengguna; // Pelapor

        abort_unless($berhak, 403, 'Anda tidak berhak melihat riwayat laporan ini.');
    }

    /**
     * Mengambil riwayat laporan perangkat yang sama (12 bulan terakhir) sesuai hak akses pengguna.
     */
    private function riwayatPerangkat(Report $report, $user): array
    {
        if (! $report->id_perangkat) {
            return ['laporan' => collect(), 'total' => 0];
        }

        $query = Report::with('status')
            ->where('id_perangkat', $report->id_perangkat)
            ->where('waktu_laporan', '>=', now()->subMonths(self::DEVICE_HISTORY_MONTHS));

        $this->applyRoleScope($query, $user);

        $laporan = $query
            ->orderByDesc('waktu_laporan')
            ->get();

        return [
            'laporan' => $laporan,
            'total' => $laporan->count(),
        ];
    }
}
