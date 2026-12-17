<?php

namespace App\Http\Controllers;

use App\Enums\Kondisi;
use App\Http\Requests\DeviceRequest;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\Room;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeviceController extends Controller
{
    /**
     * Menampilkan daftar perangkat beserta jenis, kategori, ruangan, dan gedungnya.
     */
    public function index(): View
    {
        $devices = Device::with(['deviceType.category', 'room.building'])
            ->orderBy('nama_perangkat')
            ->paginate(15);

        return view('devices.index', compact('devices'));
    }

    /**
     * Menampilkan detail perangkat beserta riwayat laporan yang dapat diakses pengguna.
     */
    public function show(Request $request, Device $device): View
    {
        $device->load(['deviceType.category', 'room.building']);

        $history = $this->accessibleReports($device, $request);
        $activeReportCount = $this->activeReportCount($history);
        $reports = $this->paginateReports($history);

        return view('devices.show', compact('device', 'reports', 'activeReportCount'));
    }

    /**
     * Menampilkan formulir tambah perangkat baru.
     */
    public function create(): View
    {
        return view('devices.create', $this->formData());
    }

    /**
     * Menyimpan perangkat baru dengan penanganan benturan kode aset unik.
     */
    public function store(DeviceRequest $request): RedirectResponse
    {
        try {
            Device::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'kode_aset' => 'Kode inventaris sudah digunakan perangkat lain.',
            ]);
        }

        return $this->redirectAfterMutation($request, 'devices.create')
            ->with('success', 'Perangkat berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah data perangkat.
     */
    public function edit(Device $device): View
    {
        return view('devices.edit', array_merge($this->formData(), compact('device')));
    }

    /**
     * Memperbarui data perangkat dengan penanganan benturan kode aset unik.
     */
    public function update(DeviceRequest $request, Device $device): RedirectResponse
    {
        try {
            $device->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'kode_aset' => 'Kode inventaris sudah digunakan perangkat lain.',
            ]);
        }

        return $this->redirectAfterMutation($request, 'devices.edit', [$device])
            ->with('success', 'Perangkat berhasil diperbarui.');
    }

    /**
     * Menghapus perangkat apabila tidak lagi direferensikan oleh laporan kerusakan.
     */
    public function destroy(Request $request, Device $device): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($device): bool {
            $device = Device::query()->lockForUpdate()->findOrFail($device->getKey());

            if ($device->reports()->exists()) {
                return false;
            }

            return (bool) $device->delete();
        });

        if (! $deleted) {
            return $this->redirectAfterMutation($request, 'dashboard')
                ->with('error', 'Perangkat tidak dapat dihapus karena masih digunakan oleh data laporan kerusakan.');
        }

        return $this->redirectAfterMutation($request, 'dashboard')
            ->with('success', 'Perangkat berhasil dihapus.');
    }

    /**
     * Query laporan perangkat yang dibatasi sesuai hak akses pengguna.
     */
    private function accessibleReports(Device $device, Request $request): HasMany
    {
        $history = $device->reports();
        $user = $request->user();

        if (! $user->hasRole(['Admin', 'Pimpinan'])) {
            $history->where('id_pelapor', $user->id_pengguna);
        }

        return $history;
    }

    /**
     * Menghitung laporan aktif dari query riwayat perangkat.
     */
    private function activeReportCount(HasMany $history): int
    {
        return (clone $history)
            ->whereDoesntHave('status', fn ($query) => $query->whereIn('nama_status', ['Selesai', 'Ditolak', 'Dibatalkan']))
            ->count();
    }

    /**
     * Memaginasi riwayat laporan perangkat terbaru.
     */
    private function paginateReports(HasMany $history): LengthAwarePaginator
    {
        return $history
            ->with(['status', 'reporter'])
            ->orderByDesc('waktu_laporan')
            ->orderByDesc('id_laporan')
            ->paginate(10);
    }

    /**
     * Menentukan tujuan redirect yang boleh diakses pengguna setelah operasi mutasi.
     *
     * @param  array<int, mixed>  $fallbackParams
     */
    private function redirectAfterMutation(Request $request, string $fallbackRoute, array $fallbackParams = []): RedirectResponse
    {
        if ($request->user()?->hasPermission('devices.view')) {
            return to_route('devices.index');
        }

        return to_route($fallbackRoute, $fallbackParams);
    }

    /**
     * Data pendukung formulir tambah dan ubah perangkat.
     *
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'types' => DeviceType::with('category')->orderBy('nama_jenis')->get(),
            'rooms' => Room::with('building')->orderBy('nama_ruangan')->get(),
            'kondisi' => Kondisi::cases(),
        ];
    }
}
