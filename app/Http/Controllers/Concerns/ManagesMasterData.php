<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait ManagesMasterData
{
    /**
     * Memvalidasi parameter pencarian `q` dengan pesan Bahasa Indonesia dan mengembalikan teks bersih.
     */
    protected function extractSearchKeyword(Request $request, string $entityLabel): string
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ], [
            'q.string' => "Pencarian {$entityLabel} harus berupa teks.",
            'q.max' => "Pencarian {$entityLabel} maksimal 255 karakter.",
        ]);

        return trim($validated['q'] ?? '');
    }

    /**
     * Menyusun pola LIKE aman dengan karakter escape `!` yang portabel di SQLite dan MySQL.
     */
    protected function buildLikePattern(string $search): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);

        return "%{$escaped}%";
    }

    /**
     * Menerapkan pencarian LIKE aman pada satu atau beberapa kolom teks.
     *
     * @param  list<string>  $columns
     */
    protected function applyColumnSearch(Builder $query, string $search, array $columns): void
    {
        if ($search === '') {
            return;
        }

        $pattern = $this->buildLikePattern($search);

        $query->where(function (Builder $nested) use ($columns, $pattern): void {
            foreach ($columns as $index => $column) {
                $clause = "{$column} LIKE ? ESCAPE '!'";

                if ($index === 0) {
                    $nested->whereRaw($clause, [$pattern]);
                } else {
                    $nested->orWhereRaw($clause, [$pattern]);
                }
            }
        });
    }

    /**
     * Mengurutkan dan melakukan pagination standar 10 data per halaman sambil mempertahankan query string.
     */
    protected function paginateSorted(Builder $query, string $sortColumn, string $primaryKey): LengthAwarePaginator
    {
        $query->orderBy($sortColumn);
        $query->orderBy($primaryKey);

        $paginator = $query->paginate(10);

        return $paginator->withQueryString();
    }

    /**
     * Menjalankan operasi simpan/ubah dan mengubah benturan unique constraint menjadi ValidationException.
     */
    protected function saveWithUniqueGuard(callable $operation, string $field, string $duplicateMessage): void
    {
        try {
            $operation();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                $field => $duplicateMessage,
            ]);
        }
    }

    /**
     * Menghapus record master data di dalam transaksi terkunci bila belum direferensikan entitas turunan.
     */
    protected function deleteUnreferencedRecord(Model $record, callable $hasReferences): bool
    {
        $modelClass = $record::class;
        $recordKey = $record->getKey();

        return DB::transaction(function () use ($modelClass, $recordKey, $hasReferences): bool {
            $locked = $modelClass::query()->lockForUpdate()->findOrFail($recordKey);

            if ($hasReferences($locked)) {
                return false;
            }

            return (bool) $locked->delete();
        });
    }

    /**
     * Menentukan tujuan redirect yang boleh diakses pengguna setelah operasi mutasi.
     *
     * @param  array<int, mixed>  $fallbackParams
     */
    protected function redirectAfterMutation(
        Request $request,
        string $module,
        string $fallbackRoute,
        array $fallbackParams = []
    ): RedirectResponse {
        $user = $request->user();

        if ($user !== null && $user->hasPermission("{$module}.view")) {
            return to_route("{$module}.index");
        }

        return to_route($fallbackRoute, $fallbackParams);
    }

    /**
     * Menyusun respons redirect standar pasca-penghapusan record master data.
     */
    protected function respondAfterDestroy(
        Request $request,
        string $module,
        bool $deleted,
        string $blockedMessage,
        string $successMessage
    ): RedirectResponse {
        $redirect = $this->redirectAfterMutation($request, $module, 'dashboard');

        if (! $deleted) {
            return $redirect->with('error', $blockedMessage);
        }

        return $redirect->with('success', $successMessage);
    }
}
