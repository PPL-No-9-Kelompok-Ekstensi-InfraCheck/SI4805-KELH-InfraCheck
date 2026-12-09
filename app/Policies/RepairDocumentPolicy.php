<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\RepairDocument;
use App\Models\User;

/**
 * Hak akses dokumentasi hasil perbaikan (PBI 18).
 *
 * Dua lapis: permission (config/permissions.php) lalu kepemilikan —
 * teknisi pemilik penugasan aktif untuk tulis, pemilik laporan untuk Pelapor.
 */
class RepairDocumentPolicy
{
    /** Setelah laporan berstatus ini, dokumentasi terkunci (tidak bisa diubah/dihapus). */
    public const STATUS_TERKUNCI = 'Selesai';

    /**
     * Melihat daftar/halaman dokumentasi suatu penugasan.
     * Teknisi tetap boleh meninjau riwayat dokumentasi pada penugasannya yang telah dialihkan.
     */
    public function viewAssignment(User $user, mixed $modelOrAssignment, ?Assignment $assignment = null): bool
    {
        $targetAssignment = $modelOrAssignment instanceof Assignment ? $modelOrAssignment : $assignment;

        if (! $targetAssignment) {
            return false;
        }

        if (! $user->hasPermission('repair-documents.view')) {
            return false;
        }

        if ($this->pemilikPenugasan($user, $targetAssignment)) {
            return true;
        }

        if ($user->hasRole('Admin') || $user->hasRole('Pimpinan')) {
            return true;
        }

        return $user->hasRole('Pelapor')
            && $targetAssignment->report?->id_pelapor === $user->id_pengguna;
    }

    /**
     * Melihat satu berkas dokumentasi.
     */
    public function view(User $user, RepairDocument $document): bool
    {
        $assignment = $document->progress?->assignment;

        if (! $assignment) {
            return false;
        }

        return $this->viewAssignment($user, $assignment);
    }

    /**
     * Mengunggah dokumentasi baru pada penugasan aktif.
     */
    public function upload(User $user, mixed $modelOrAssignment, ?Assignment $assignment = null): bool
    {
        $targetAssignment = $modelOrAssignment instanceof Assignment ? $modelOrAssignment : $assignment;

        if (! $targetAssignment) {
            return false;
        }

        return $user->hasPermission('repair-documents.create')
            && $this->pemilikPenugasanAktif($user, $targetAssignment)
            && ! self::isTerkunci($targetAssignment);
    }

    /**
     * Mengganti berkas dokumentasi pada penugasan aktif.
     */
    public function update(User $user, RepairDocument $document): bool
    {
        $assignment = $document->progress?->assignment;

        if (! $assignment) {
            return false;
        }

        return $user->hasPermission('repair-documents.update')
            && $this->pemilikPenugasanAktif($user, $assignment)
            && ! self::isTerkunci($assignment);
    }

    /**
     * Menghapus dokumentasi pada penugasan aktif.
     */
    public function delete(User $user, RepairDocument $document): bool
    {
        $assignment = $document->progress?->assignment;

        if (! $assignment) {
            return false;
        }

        return $user->hasPermission('repair-documents.delete')
            && $this->pemilikPenugasanAktif($user, $assignment)
            && ! self::isTerkunci($assignment);
    }

    /**
     * Apakah laporan pada penugasan sudah berstatus final/terkunci.
     */
    public static function isTerkunci(Assignment $assignment): bool
    {
        $namaStatus = $assignment->report?->status?->nama_status;

        return $namaStatus !== null
            && in_array($namaStatus, RepairDocument::STATUS_TERKUNCI, true);
    }

    /**
     * Alias instance untuk mengecek apakah laporan pada penugasan terkunci.
     */
    public function terkunci(Assignment $assignment): bool
    {
        return self::isTerkunci($assignment);
    }

    private function pemilikPenugasan(User $user, Assignment $assignment): bool
    {
        return $user->hasRole('Teknisi') && $assignment->id_teknisi === $user->id_pengguna;
    }

    private function pemilikPenugasanAktif(User $user, Assignment $assignment): bool
    {
        return $this->pemilikPenugasan($user, $assignment)
            && strtolower((string) $assignment->status_penugasan) === 'aktif';
    }
}
