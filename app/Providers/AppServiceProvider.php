<?php

namespace App\Providers;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\AccessService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(AccessService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Semua ability dengan format "modul.aksi" dicek ke permission catalog.
        Gate::before(function (User $user, string $ability): ?bool {
            if (! str_contains($ability, '.')) {
                return null;
            }

            return app(AccessService::class)->can($user, $ability) ? true : null;
        });
    }
}
