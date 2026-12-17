<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesMasterData;
use App\Http\Requests\BuildingRequest;
use App\Models\Building;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuildingController extends Controller
{
    use ManagesMasterData;

    /**
     * Menampilkan daftar gedung beserta jumlah ruangan, perangkat, dan fitur pencarian.
     */
    public function index(Request $request): View
    {
        $search = $this->extractSearchKeyword($request, 'gedung');

        $query = Building::query();
        $query->withCount(['rooms', 'devices']);
        $this->applyColumnSearch($query, $search, ['kode_gedung', 'nama_gedung']);

        $buildings = $this->paginateSorted($query, 'kode_gedung', 'id_gedung');

        return view('buildings.index', compact('buildings', 'search'));
    }

    /**
     * Menampilkan formulir tambah gedung baru.
     */
    public function create(): View
    {
        return view('buildings.create');
    }

    /**
     * Menyimpan data gedung baru dengan penanganan benturan kode unik konkurensi.
     */
    public function store(BuildingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->saveWithUniqueGuard(
            fn () => Building::create($validated),
            'kode_gedung',
            'Kode gedung sudah digunakan.'
        );

        return $this->redirectAfterMutation($request, 'buildings', 'buildings.create')
            ->with('success', 'Gedung berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah data gedung.
     */
    public function edit(Building $building): View
    {
        return view('buildings.edit', compact('building'));
    }

    /**
     * Memperbarui data gedung dengan penanganan benturan kode unik konkurensi.
     */
    public function update(BuildingRequest $request, Building $building): RedirectResponse
    {
        $validated = $request->validated();

        $this->saveWithUniqueGuard(
            fn () => $building->update($validated),
            'kode_gedung',
            'Kode gedung sudah digunakan.'
        );

        return $this->redirectAfterMutation($request, 'buildings', 'buildings.edit', [$building])
            ->with('success', 'Gedung berhasil diperbarui.');
    }

    /**
     * Menghapus gedung apabila belum memiliki relasi ruangan.
     */
    public function destroy(Request $request, Building $building): RedirectResponse
    {
        $deleted = $this->deleteUnreferencedRecord(
            $building,
            fn (Building $locked): bool => $locked->rooms()->exists()
        );

        return $this->respondAfterDestroy(
            $request,
            'buildings',
            $deleted,
            'Gedung tidak dapat dihapus karena masih memiliki ruangan.',
            'Gedung berhasil dihapus.'
        );
    }
}
