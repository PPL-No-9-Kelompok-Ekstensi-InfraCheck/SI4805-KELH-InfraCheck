<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesMasterData;
use App\Http\Requests\InfrastructureCategoryRequest;
use App\Models\InfrastructureCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InfrastructureCategoryController extends Controller
{
    use ManagesMasterData;

    /**
     * Menampilkan daftar kategori infrastruktur beserta jumlah jenis perangkat, perangkat, dan pencarian.
     */
    public function index(Request $request): View
    {
        $search = $this->extractSearchKeyword($request, 'kategori');

        $query = InfrastructureCategory::query();
        $query->withCount(['deviceTypes', 'devices']);
        $this->applyColumnSearch($query, $search, ['nama_kategori']);

        $categories = $this->paginateSorted($query, 'nama_kategori', 'id_kategori');

        return view('categories.index', compact('categories', 'search'));
    }

    /**
     * Menampilkan formulir tambah kategori infrastruktur.
     */
    public function create(): View
    {
        return view('categories.create');
    }

    /**
     * Menyimpan kategori infrastruktur baru dengan penanganan benturan nama unik konkurensi.
     */
    public function store(InfrastructureCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->saveWithUniqueGuard(
            fn () => InfrastructureCategory::create($validated),
            'nama_kategori',
            'Nama kategori sudah digunakan.'
        );

        return $this->redirectAfterMutation($request, 'categories', 'categories.create')
            ->with('success', 'Kategori infrastruktur berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah kategori infrastruktur.
     */
    public function edit(InfrastructureCategory $category): View
    {
        return view('categories.edit', compact('category'));
    }

    /**
     * Memperbarui kategori infrastruktur dengan penanganan benturan nama unik konkurensi.
     */
    public function update(InfrastructureCategoryRequest $request, InfrastructureCategory $category): RedirectResponse
    {
        $validated = $request->validated();

        $this->saveWithUniqueGuard(
            fn () => $category->update($validated),
            'nama_kategori',
            'Nama kategori sudah digunakan.'
        );

        return $this->redirectAfterMutation($request, 'categories', 'categories.edit', [$category])
            ->with('success', 'Kategori infrastruktur berhasil diperbarui.');
    }

    /**
     * Menghapus kategori apabila belum digunakan oleh jenis perangkat.
     */
    public function destroy(Request $request, InfrastructureCategory $category): RedirectResponse
    {
        $deleted = $this->deleteUnreferencedRecord(
            $category,
            fn (InfrastructureCategory $locked): bool => $locked->deviceTypes()->exists()
        );

        return $this->respondAfterDestroy(
            $request,
            'categories',
            $deleted,
            'Kategori tidak dapat dihapus karena masih digunakan oleh jenis perangkat.',
            'Kategori infrastruktur berhasil dihapus.'
        );
    }
}
