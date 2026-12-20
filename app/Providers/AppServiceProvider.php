<?php

namespace App\Providers;

use App\Models\User;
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
        // Textbausteine verwalten darf nur der Inhaber (Rolle des verknüpften Mitarbeiters).
        Gate::define('manage-text-templates', fn (User $user) => $user->employee?->role === 'Inhaber');
    }
}
