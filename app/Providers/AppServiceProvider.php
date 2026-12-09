<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pagination in the Bootstrap 5 look of the Velzon theme.
        Paginator::useBootstrapFive();

        // @can('users.manage') and can: middleware use the SoleXpro roles: the super admin may do everything,
        // others what their roles for every programme allow (programme-only roles count in the apps).
        Gate::before(function (User $user, string $ability) {
            if (! $user->active) {
                return false;
            }
            if ($user->is_super) {
                return true;
            }
            return Permissions::exists($ability) ? $user->canProx($ability) : null;
        });
    }
}
