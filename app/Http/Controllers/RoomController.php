<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoomRequest;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomController extends Controller
{
    /**
     * Menampilkan daftar ruangan beserta relasi gedung, jumlah referensi, filter gedung, dan pencarian.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'id_gedung' => ['bail', 'nullable', 'integer', Rule::exists('buildings', 'id_gedung')],
        ], [
            'q.string' => 'Pencarian ruangan harus berupa teks.',
            'q.max' => 'Pencarian ruangan maksimal 255 karakter.',
            'id_gedung.integer' => 'Filter gedung tidak valid.',
            'id_gedung.exists' => 'Gedung yang dipilih pada filter tidak tersedia.',
        ]);

        $search = trim($validated['q'] ?? '');
        $selectedBuilding = isset($validated['id_gedung']) ? (int) $validated['id_gedung'] : null;

        $rooms = Room::query()
            ->with('building')
            ->withCount(['devices', 'reports'])
            ->when($selectedBuilding !== null, function ($query) use ($selectedBuilding) {
                $query->where('id_gedung', $selectedBuilding);
            })
            ->when($search !== '', function ($query) use ($search) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

                $query->where(function ($query) use ($pattern) {
                    $query->whereRaw("kode_ruangan LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("nama_ruangan LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('building', function ($query) use ($pattern) {
                            $query->whereRaw("kode_gedung LIKE ? ESCAPE '!'", [$pattern])
                                ->orWhereRaw("nama_gedung LIKE ? ESCAPE '!'", [$pattern]);
                        });
                });
            })
            ->orderBy('kode_ruangan')
            ->orderBy('id_ruangan')
            ->paginate(10)
            ->withQueryString();

        $buildings = Building::query()->orderBy('kode_gedung')->orderBy('id_gedung')->get();

        return view('rooms.index', compact('rooms', 'search', 'buildings', 'selectedBuilding'));
    }

    /**
     * Menampilkan formulir tambah ruangan baru.
     */
    public function create(): View
    {
        $buildings = Building::query()->orderBy('kode_gedung')->orderBy('id_gedung')->get();

        return view('rooms.create', compact('buildings'));
    }

    /**
     * Menyimpan ruangan baru dengan penanganan jika gedung terhapus bersamaan.
     */
    public function store(RoomRequest $request): RedirectResponse
    {
        try {
            Room::create($request->validated());
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw ValidationException::withMessages([
                    'id_gedung' => 'Gedung yang dipilih tidak tersedia.',
                ]);
            }

            throw $exception;
        }

        return $this->redirectAfterMutation($request, 'rooms.create')
            ->with('success', 'Ruangan berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah data ruangan.
     */
    public function edit(Room $room): View
    {
        $buildings = Building::query()->orderBy('kode_gedung')->orderBy('id_gedung')->get();

        return view('rooms.edit', compact('room', 'buildings'));
    }

    /**
     * Memperbarui data ruangan dengan penanganan jika gedung terhapus bersamaan.
     */
    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        try {
            $room->update($request->validated());
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw ValidationException::withMessages([
                    'id_gedung' => 'Gedung yang dipilih tidak tersedia.',
                ]);
            }

            throw $exception;
        }

        return $this->redirectAfterMutation($request, 'rooms.edit', [$room])
            ->with('success', 'Ruangan berhasil diperbarui.');
    }

    /**
     * Menghapus ruangan apabila tidak lagi direferensikan oleh perangkat maupun laporan.
     */
    public function destroy(Request $request, Room $room): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($room): bool {
            // Kunci baris induk sebelum memeriksa relasi agar insert FK bersamaan menunggu.
            $room = Room::query()->lockForUpdate()->findOrFail($room->getKey());

            if ($room->devices()->exists() || $room->reports()->exists()) {
                return false;
            }

            return (bool) $room->delete();
        });

        if (! $deleted) {
            return $this->redirectAfterMutation($request, 'dashboard')
                ->with('error', 'Ruangan tidak dapat dihapus karena masih direferensikan perangkat atau laporan.');
        }

        return $this->redirectAfterMutation($request, 'dashboard')
            ->with('success', 'Ruangan berhasil dihapus.');
    }

    /**
     * Menentukan tujuan redirect yang boleh diakses pengguna setelah operasi mutasi.
     *
     * @param  array<int, mixed>  $fallbackParams
     */
    private function redirectAfterMutation(Request $request, string $fallbackRoute, array $fallbackParams = []): RedirectResponse
    {
        if ($request->user()?->hasPermission('rooms.view')) {
            return to_route('rooms.index');
        }

        return to_route($fallbackRoute, $fallbackParams);
    }

    /**
     * Memeriksa apakah exception database merupakan pelanggaran foreign key.
     */
    private function isForeignKeyViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return $sqlState === '23000' && in_array($driverCode, [1452, 19, 787], true);
    }
}
