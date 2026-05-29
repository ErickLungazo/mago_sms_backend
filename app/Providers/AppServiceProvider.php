<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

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
        // Implicitly grant "Super Admin" role all permissions
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('admin')) {
                return true;
            }
            
            // For the prototype, allow all authenticated users to pass policy checks
            // The controllers implement their own additional role checks via authorizeRoles()
            if (in_array($ability, ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete'])) {
                return true;
            }
        });
    }
}
