<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeviceTypeRequest;
use App\Models\DeviceType;
use App\Models\InfrastructureCategory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeviceTypeController extends Controller
{
    /**
     * Menampilkan daftar jenis perangkat beserta kategorinya.
     */
    public function index(): View
    {
        $types = DeviceType::with('category')->orderBy('nama_jenis')->get();

        return view('device-types.index', compact('types'));
    }

    /**
     * Menampilkan formulir tambah jenis perangkat baru.
     */
    public function create(): View
    {
        $categories = InfrastructureCategory::orderBy('nama_kategori')->get();

        return view('device-types.create', compact('categories'));
    }

    /**
     * Menyimpan jenis perangkat baru dengan penanganan benturan nama unik.
     */
    public function store(DeviceTypeRequest $request): RedirectResponse
    {
        try {
            DeviceType::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nama_jenis' => 'Nama jenis perangkat sudah terdaftar.',
            ]);
        }

        return $this->redirectAfterMutation($request, 'device-types.create')
            ->with('success', 'Jenis perangkat berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah jenis perangkat.
     */
    public function edit(DeviceType $deviceType): View
    {
        $categories = InfrastructureCategory::orderBy('nama_kategori')->get();

        return view('device-types.edit', compact('deviceType', 'categories'));
    }

    /**
     * Memperbarui jenis perangkat dengan penanganan benturan nama unik.
     */
    public function update(DeviceTypeRequest $request, DeviceType $deviceType): RedirectResponse
    {
        try {
            $deviceType->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nama_jenis' => 'Nama jenis perangkat sudah terdaftar.',
            ]);
        }

        return $this->redirectAfterMutation($request, 'device-types.edit', [$deviceType])
            ->with('success', 'Jenis perangkat berhasil diperbarui.');
    }

    /**
     * Menghapus jenis perangkat apabila tidak lagi direferensikan perangkat.
     */
    public function destroy(Request $request, DeviceType $deviceType): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($deviceType): bool {
            $deviceType = DeviceType::query()->lockForUpdate()->findOrFail($deviceType->getKey());

            if ($deviceType->devices()->exists()) {
                return false;
            }

            return (bool) $deviceType->delete();
        });

        if (! $deleted) {
            return $this->redirectAfterMutation($request, 'dashboard')
                ->with('error', 'Jenis perangkat tidak dapat dihapus karena masih digunakan oleh data perangkat.');
        }

        return $this->redirectAfterMutation($request, 'dashboard')
            ->with('success', 'Jenis perangkat berhasil dihapus.');
    }

    /**
     * Menentukan tujuan redirect yang boleh diakses pengguna setelah operasi mutasi.
     *
     * @param  array<int, mixed>  $fallbackParams
     */
    private function redirectAfterMutation(Request $request, string $fallbackRoute, array $fallbackParams = []): RedirectResponse
    {
        if ($request->user()?->hasPermission('device-types.view')) {
            return to_route('device-types.index');
        }

        return to_route($fallbackRoute, $fallbackParams);
    }
}
