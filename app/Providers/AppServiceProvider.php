<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CurrentBarbershop;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentBarbershop::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configurar la barbería (datos, servicios, barberos): solo el dueño.
        Gate::define('manage-barbershop', fn (User $user) => $user->hasRole(UserRole::Owner));

        // Administrar todas las barberías (HU-03 / HU-04).
        Gate::define('superadmin', fn (User $user) => $user->isSuperadmin());
    }
}
