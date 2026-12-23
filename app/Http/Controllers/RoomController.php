<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesMasterData;
use App\Http\Requests\RoomRequest;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomController extends Controller
{
    use ManagesMasterData;

    /**
     * Menampilkan daftar ruangan beserta relasi gedung, jumlah referensi, filter gedung, dan pencarian.
     */
    public function index(Request $request): View
    {
        [$search, $selectedBuilding] = $this->extractRoomFilters($request);

        $query = Room::query();
        $query->with('building');
        $query->withCount(['devices', 'reports']);
        $query->forBuilding($selectedBuilding);

        if ($search !== '') {
            $query->matchingPattern($this->buildLikePattern($search));
        }

        $rooms = $this->paginateSorted($query, 'kode_ruangan', 'id_ruangan');
        $buildings = Building::orderedList();

        return view('rooms.index', compact('rooms', 'search', 'buildings', 'selectedBuilding'));
    }

    /**
     * Menampilkan formulir tambah ruangan baru.
     */
    public function create(): View
    {
        $buildings = Building::orderedList();

        return view('rooms.create', compact('buildings'));
    }

    /**
     * Menyimpan ruangan baru dengan penguncian gedung untuk mencegah duplikasi dan FK konkurensi.
     */
    public function store(RoomRequest $request): RedirectResponse
    {
        $this->persistRoom($request->validated());

        return $this->redirectAfterMutation($request, 'rooms', 'rooms.create')
            ->with('success', 'Ruangan berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah data ruangan.
     */
    public function edit(Room $room): View
    {
        $buildings = Building::orderedList();

        return view('rooms.edit', compact('room', 'buildings'));
    }

    /**
     * Memperbarui data ruangan dengan penguncian gedung untuk mencegah duplikasi dan FK konkurensi.
     */
    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $this->persistRoom($request->validated(), $room);

        return $this->redirectAfterMutation($request, 'rooms', 'rooms.edit', [$room])
            ->with('success', 'Ruangan berhasil diperbarui.');
    }

    /**
     * Menghapus ruangan apabila tidak lagi direferensikan oleh perangkat maupun laporan.
     */
    public function destroy(Request $request, Room $room): RedirectResponse
    {
        $deleted = $this->deleteUnreferencedRecord(
            $room,
            fn (Room $locked): bool => $locked->hasReferences()
        );

        return $this->respondAfterDestroy(
            $request,
            'rooms',
            $deleted,
            'Ruangan tidak dapat dihapus karena masih direferensikan perangkat atau laporan.',
            'Ruangan berhasil dihapus.'
        );
    }

    /**
     * Memvalidasi filter pencarian teks dan gedung pada daftar ruangan.
     *
     * @return array{0: string, 1: int|null}
     */
    private function extractRoomFilters(Request $request): array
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

        return [$search, $selectedBuilding];
    }

    /**
     * Menyimpan atau memperbarui ruangan serta menerjemahkan pelanggaran integritas database.
     *
     * @param  array<string, mixed>  $validated
     */
    private function persistRoom(array $validated, ?Room $room = null): void
    {
        try {
            DB::transaction(fn () => $this->saveLockedRoom($validated, $room));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'kode_ruangan' => 'Kode ruangan sudah digunakan pada gedung yang dipilih.',
            ]);
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw ValidationException::withMessages([
                    'id_gedung' => 'Gedung yang dipilih tidak tersedia.',
                ]);
            }

            throw $exception;
        }
    }

    /**
     * Memvalidasi ulang gedung dan keunikan kode ruangan dalam transaksi terkunci lalu menyimpan data.
     *
     * @param  array<string, mixed>  $validated
     */
    private function saveLockedRoom(array $validated, ?Room $room): void
    {
        $this->ensureBuildingAndCodeValid(
            (int) $validated['id_gedung'],
            (string) $validated['kode_ruangan'],
            $room
        );

        if ($room === null) {
            Room::create($validated);

            return;
        }

        $room->update($validated);
    }

    /**
     * Mengunci gedung induk dan memastikan kode ruangan belum digunakan pada gedung tersebut.
     */
    private function ensureBuildingAndCodeValid(int $buildingId, string $roomCode, ?Room $room): void
    {
        if (! Building::existsLocked($buildingId)) {
            throw ValidationException::withMessages([
                'id_gedung' => 'Gedung yang dipilih tidak tersedia.',
            ]);
        }

        if (Room::codeExistsInBuilding($buildingId, $roomCode, $room?->getKey())) {
            throw ValidationException::withMessages([
                'kode_ruangan' => 'Kode ruangan sudah digunakan pada gedung yang dipilih.',
            ]);
        }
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
