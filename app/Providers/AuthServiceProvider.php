<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register authorization services.
     *
     * Authorization rules are defined during application bootstrapping.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap application authorization rules.
     */
    public function boot(): void
    {
        /*
         * Allow super administrators to bypass Gate authorization checks.
         */
        Gate::before(
            function (
                User $user,
                string $ability,
                mixed ...$arguments
            ): ?bool {
                return $user->hasRole('super-admin')
                    ? true
                    : null;
            }
        );

        /*
         * Define role-based authorization.
         * A user must have at least one of the requested roles.
         */
        Gate::define(
            'role',
            function (User $user, string ...$roles): bool {
                if ($roles === []) {
                    return false;
                }

                foreach ($roles as $role) {
                    if (
                        trim($role) !== ''
                        && $user->hasRole($role)
                    ) {
                        return true;
                    }
                }

                return false;
            }
        );

        /*
         * Define permission-based authorization.
         * A user must have at least one of the requested permissions.
         */
        Gate::define(
            'permission',
            function (User $user, string ...$permissions): bool {
                if ($permissions === []) {
                    return false;
                }

                foreach ($permissions as $permission) {
                    if (
                        trim($permission) !== ''
                        && $user->hasPermission($permission)
                    ) {
                        return true;
                    }
                }

                return false;
            }
        );
    }
}
