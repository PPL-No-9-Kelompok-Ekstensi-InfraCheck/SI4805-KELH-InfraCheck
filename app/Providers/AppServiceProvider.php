<?php

namespace App\Providers;

use App\Models\RepairDocument;
use App\Models\User;
use App\Policies\RepairDocumentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Daftar gate pengelolaan master data khusus Admin aktif.
     *
     * @var list<string>
     */
    private const MASTER_DATA_GATES = [
        'manage-buildings',
        'manage-rooms',
        'manage-categories',
    ];

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(RepairDocument::class, RepairDocumentPolicy::class);

        $this->registerMasterDataGates();
    }

    /**
     * Mendaftarkan gate pengelolaan master data (Gedung, Ruangan, Kategori).
     */
    private function registerMasterDataGates(): void
    {
        $canManageMasterData = static fn (User $user): bool => $user->akun_aktif && $user->isAdmin();

        foreach (self::MASTER_DATA_GATES as $gate) {
            Gate::define($gate, $canManageMasterData);
        }
    }
}
