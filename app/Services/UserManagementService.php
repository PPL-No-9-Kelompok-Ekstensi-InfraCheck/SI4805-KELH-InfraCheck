<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Comment;
use App\Models\Report;
use App\Models\Role;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

class UserManagementService
{
    private const ADMIN_ROLE = 'Admin';

    /**
     * Mengambil daftar pengguna dengan pencarian nama, email, atau NIM/NIP.
     */
    public function searchUsers(string $search, int $perPage = 10): LengthAwarePaginator
    {
        return User::with('role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nim_nip', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Membuat akun pengguna baru.
     */
    public function createUser(array $data, bool $isActive): User
    {
        return User::create([
            'id_peran' => $data['id_peran'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'kata_sandi_hash' => Hash::make($data['password']),
            'nim_nip' => $data['nim_nip'] ?? null,
            'unit' => $data['unit'] ?? null,
            'kontak' => $data['kontak'] ?? null,
            'akun_aktif' => $isActive,
        ]);
    }

    /**
     * Memvalidasi batasan bisnis sebelum pembaruan akun pengguna.
     *
     * @return array<string, string>|null
     */
    public function validateUpdateConstraints(
        User $target,
        User $actor,
        int $newRoleId,
        bool $newActive
    ): ?array {
        $isSelf = (int) $target->id_pengguna === (int) $actor->id_pengguna;

        if ($isSelf && ! $actor->isAdmin() && $this->roleExceedsCurrentPermissions($actor, $newRoleId)) {
            return ['id_peran' => 'Anda tidak dapat meningkatkan hak akses Anda sendiri.'];
        }

        if ($isSelf && $target->akun_aktif && ! $newActive) {
            return ['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'];
        }

        if ($this->wouldLeaveNoActiveAdmin($target, $newRoleId, $newActive)) {
            return ['user' => 'Perubahan tidak dapat disimpan karena akan menghilangkan Admin aktif terakhir.'];
        }

        return null;
    }

    /**
     * Memperbarui data pengguna dan mengembalikan true jika Admin menurunkan role dirinya sendiri.
     */
    public function updateUser(User $target, User $actor, array $data, ?bool $activeFlag): bool
    {
        $payload = [
            'id_peran' => $data['id_peran'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'nim_nip' => $data['nim_nip'] ?? null,
            'unit' => $data['unit'] ?? null,
            'kontak' => $data['kontak'] ?? null,
        ];

        if (! empty($data['password'])) {
            $payload['kata_sandi_hash'] = Hash::make($data['password']);
        }

        if ($activeFlag !== null) {
            $payload['akun_aktif'] = $activeFlag;
        }

        $target->update($payload);

        $isSelf = (int) $target->id_pengguna === (int) $actor->id_pengguna;
        $adminRoleId = $this->adminRoleId();

        return $isSelf && $adminRoleId !== null && (int) $data['id_peran'] !== $adminRoleId;
    }

    /**
     * Memvalidasi batasan bisnis sebelum penghapusan akun pengguna.
     */
    public function validateDeletionConstraints(User $target, User $actor): ?string
    {
        if ((int) $target->id_pengguna === (int) $actor->id_pengguna) {
            return 'Anda tidak dapat menghapus akun Anda sendiri.';
        }

        if ($this->wouldRemoveLastActiveAdmin($target)) {
            return 'Akun tidak dapat dihapus karena akan menghilangkan Admin aktif terakhir.';
        }

        $blockers = $this->deletionBlockers($target);

        if ($blockers !== []) {
            return 'Pengguna tidak dapat dihapus karena masih memiliki data terkait: '
                .implode(', ', $blockers).'.';
        }

        return null;
    }

    /**
     * Menghapus pengguna secara permanen; mengembalikan false jika terhalang foreign key.
     */
    public function deleteUser(User $target): bool
    {
        try {
            $target->delete();

            return true;
        } catch (QueryException) {
            return false;
        }
    }

    /**
     * Daftar data terkait yang menghalangi penghapusan pengguna.
     *
     * @return list<string>
     */
    private function deletionBlockers(User $user): array
    {
        $blockers = [];

        if ($this->hasUserReports($user)) {
            $blockers[] = 'laporan';
        }

        if ($this->hasUserAssignments($user)) {
            $blockers[] = 'penugasan';
        }

        if (Comment::query()->where('id_pengguna', $user->id_pengguna)->exists()) {
            $blockers[] = 'komentar';
        }

        if (StatusHistory::query()->where('id_pengubah', $user->id_pengguna)->exists()) {
            $blockers[] = 'riwayat perubahan status';
        }

        return $blockers;
    }

    private function hasUserReports(User $user): bool
    {
        return Report::query()
            ->where(function ($query) use ($user) {
                $query->where('id_pelapor', $user->id_pengguna)
                    ->orWhere('id_admin_verifikator', $user->id_pengguna);
            })
            ->exists();
    }

    private function hasUserAssignments(User $user): bool
    {
        return Assignment::query()
            ->where(function ($query) use ($user) {
                $query->where('id_teknisi', $user->id_pengguna)
                    ->orWhere('id_admin_penugas', $user->id_pengguna);
            })
            ->exists();
    }

    private function roleExceedsCurrentPermissions(User $user, int $roleId): bool
    {
        $currentCodes = $user->permissionCodes();
        $newRole = Role::with('permissions')->find($roleId);
        $newCodes = $newRole?->permissions->pluck('kode')->all() ?? [];

        return array_diff($newCodes, $currentCodes) !== [];
    }

    private function adminRoleId(): ?int
    {
        $adminRoleId = Role::where('nama_peran', self::ADMIN_ROLE)->value('id_peran');

        return $adminRoleId === null ? null : (int) $adminRoleId;
    }

    private function isActiveAdmin(User $user): bool
    {
        $adminRoleId = $this->adminRoleId();

        return $adminRoleId !== null
            && $user->akun_aktif
            && (int) $user->id_peran === $adminRoleId;
    }

    private function otherActiveAdminCount(User $user): int
    {
        return User::query()
            ->where('id_peran', $this->adminRoleId())
            ->where('akun_aktif', true)
            ->where('id_pengguna', '!=', $user->id_pengguna)
            ->count();
    }

    private function wouldRemoveLastActiveAdmin(User $user): bool
    {
        return $this->isActiveAdmin($user)
            && $this->otherActiveAdminCount($user) === 0;
    }

    private function wouldLeaveNoActiveAdmin(User $user, int $newRoleId, bool $newActive): bool
    {
        $adminRoleId = $this->adminRoleId();

        if ($adminRoleId === null || ! $this->isActiveAdmin($user)) {
            return false;
        }

        if ($newActive && $newRoleId === $adminRoleId) {
            return false;
        }

        return $this->otherActiveAdminCount($user) === 0;
    }
}
