<?php

declare(strict_types=1);

namespace App\Core\System;

use App\Core\Modules\PermissionRegistry;
use App\Core\System\Policies\SystemPolicy;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * System tools (task 3.10, ADR 0017): the system.view, system.cache and system.logs permissions
 * and abilities, and their admin API.
 */
final class SystemServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('System', SystemPolicy::PERMISSIONS);

        Gate::define('system.view', fn (User $user): bool => $this->app->make(SystemPolicy::class)->view($user));
        Gate::define('system.cache', fn (User $user): bool => $this->app->make(SystemPolicy::class)->clearCache($user));
        Gate::define('system.logs', fn (User $user): bool => $this->app->make(SystemPolicy::class)->logs($user));

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
