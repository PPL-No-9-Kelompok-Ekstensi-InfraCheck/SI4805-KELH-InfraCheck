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
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(RepairDocument::class, RepairDocumentPolicy::class);

        Gate::define('manage-buildings', function (User $user): bool {
            return $user->akun_aktif && $user->isAdmin();
        });

        Gate::define('manage-rooms', function (User $user): bool {
            return $user->akun_aktif && $user->isAdmin();
        });

        Gate::define('manage-categories', function (User $user): bool {
            return $user->akun_aktif && $user->isAdmin();
        });
    }
}
