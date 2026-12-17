<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuildingRequest;
use App\Models\Building;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BuildingController extends Controller
{
    /**
     * Menampilkan daftar gedung beserta jumlah ruangan, perangkat, dan fitur pencarian.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ], [
            'q.string' => 'Pencarian gedung harus berupa teks.',
            'q.max' => 'Pencarian gedung maksimal 255 karakter.',
        ]);
        $search = trim($validated['q'] ?? '');

        $buildings = Building::query()
            ->withCount(['rooms', 'devices'])
            ->when($search !== '', function ($query) use ($search) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

                $query->where(function ($query) use ($pattern) {
                    $query->whereRaw("kode_gedung LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("nama_gedung LIKE ? ESCAPE '!'", [$pattern]);
                });
            })
            ->orderBy('kode_gedung')
            ->orderBy('id_gedung')
            ->paginate(10)
            ->withQueryString();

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
        try {
            Building::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'kode_gedung' => 'Kode gedung sudah digunakan.',
            ]);
        }

        return $this->redirectAfterMutation($request, 'buildings.create')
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
        try {
            $building->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'kode_gedung' => 'Kode gedung sudah digunakan.',
            ]);
        }

        return $this->redirectAfterMutation($request, 'buildings.edit', [$building])
            ->with('success', 'Gedung berhasil diperbarui.');
    }

    /**
     * Menghapus gedung apabila belum memiliki relasi ruangan.
     */
    public function destroy(Request $request, Building $building): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($building): bool {
            // Kunci baris induk sebelum memeriksa ruangan agar insert FK bersamaan menunggu.
            $building = Building::query()->lockForUpdate()->findOrFail($building->getKey());

            if ($building->rooms()->exists()) {
                return false;
            }

            return (bool) $building->delete();
        });

        if (! $deleted) {
            return $this->redirectAfterMutation($request, 'dashboard')
                ->with('error', 'Gedung tidak dapat dihapus karena masih memiliki ruangan.');
        }

        return $this->redirectAfterMutation($request, 'dashboard')
            ->with('success', 'Gedung berhasil dihapus.');
    }

    /**
     * Menentukan tujuan redirect yang boleh diakses pengguna setelah operasi mutasi.
     *
     * @param  array<int, mixed>  $fallbackParams
     */
    private function redirectAfterMutation(Request $request, string $fallbackRoute, array $fallbackParams = []): RedirectResponse
    {
        if ($request->user()?->hasPermission('buildings.view')) {
            return to_route('buildings.index');
        }

        return to_route($fallbackRoute, $fallbackParams);
    }
}
