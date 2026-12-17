<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService
    ) {}

    /**
     * Menampilkan daftar pengguna.
     */
    public function index(Request $request): View
    {
        $this->ensurePermission('users.view');

        $search = trim((string) $request->query('q', ''));
        $users = $this->userService->searchUsers($search);

        return view('users.index', compact('users', 'search'));
    }

    /**
     * Menampilkan form tambah pengguna.
     */
    public function create(): View
    {
        $this->ensurePermission('users.create');

        return view('users.create', ['roles' => Auth::user()->assignableRoles()]);
    }

    /**
     * Menyimpan pengguna baru.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->ensurePermission('users.create');

        $isActive = $request->has('akun_aktif')
            ? $request->boolean('akun_aktif')
            : true;

        $this->userService->createUser($request->validated(), $isActive);

        return redirect()
            ->route('users.index')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit pengguna.
     */
    public function edit(User $user): View
    {
        $this->ensurePermission('users.update');
        $this->ensureTargetIsManageable($user);

        return view('users.edit', [
            'user' => $user,
            'roles' => Auth::user()->assignableRoles(),
        ]);
    }

    /**
     * Memperbarui data pengguna.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensurePermission('users.update');
        $this->ensureTargetIsManageable($user);

        $data = $request->validated();
        $actor = $request->user();
        $activeFlag = $request->has('akun_aktif') ? $request->boolean('akun_aktif') : null;
        $newActive = $activeFlag ?? (bool) $user->akun_aktif;

        $error = $this->userService->validateUpdateConstraints($user, $actor, (int) $data['id_peran'], $newActive);

        if ($error !== null) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors($error);
        }

        $demotedSelfFromAdmin = $this->userService->updateUser($user, $actor, $data, $activeFlag);

        if ($demotedSelfFromAdmin) {
            return redirect()
                ->route('dashboard')
                ->with('status', 'Data pengguna berhasil diperbarui. Hak akses Admin Anda telah diubah.');
        }

        return redirect()
            ->route('users.index')
            ->with('status', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus pengguna secara permanen dari database.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensurePermission('users.delete');
        $this->ensureTargetIsManageable($user);

        $error = $this->userService->validateDeletionConstraints($user, $request->user());

        if ($error !== null) {
            return redirect()
                ->route('users.index')
                ->withErrors(['user' => $error]);
        }

        if (! $this->userService->deleteUser($user)) {
            return redirect()
                ->route('users.index')
                ->withErrors(['user' => 'Pengguna tidak dapat dihapus karena masih memiliki data terkait.']);
        }

        return redirect()
            ->route('users.index')
            ->with('status', 'Pengguna berhasil dihapus secara permanen.');
    }

    /**
     * Memastikan pengguna yang sedang login memiliki hak akses tertentu.
     */
    private function ensurePermission(string $code): void
    {
        $user = Auth::user();

        abort_unless(
            $user !== null && $user->hasPermission($code),
            403,
            'Anda tidak memiliki hak akses untuk tindakan ini.'
        );
    }

    /**
     * Memastikan pengguna non-Admin tidak mengelola akun ber-role Admin.
     */
    private function ensureTargetIsManageable(User $target): void
    {
        $actor = Auth::user();

        abort_if(
            $actor !== null && ! $actor->isAdmin() && $target->isAdmin(),
            403,
            'Anda tidak memiliki hak akses untuk mengelola akun Admin.'
        );
    }
}
