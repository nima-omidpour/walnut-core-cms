<?php

declare(strict_types=1);

namespace App\Core\Users;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Modules\PermissionRegistry;
use App\Core\Users\Actions\SyncPermissions;
use App\Core\Users\Console\SyncPermissionsCommand;
use App\Core\Users\Models\Role;
use App\Core\Users\Policies\RolePolicy;
use App\Core\Users\Policies\UserPolicy;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Users, roles and permissions: declares the core permissions, registers the policies and
 * routes, and keeps the permissions table in step when a module is enabled.
 */
final class UsersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $registry = $this->app->make(PermissionRegistry::class);
        $registry->register('Users', ['users.view', 'users.create', 'users.update', 'users.delete']);
        $registry->register('Roles', ['roles.view', 'roles.create', 'roles.update', 'roles.delete']);

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        $this->app->make(HookManager::class)->action(
            CoreHooks::MODULE_ENABLED,
            fn () => $this->app->make(SyncPermissions::class)->handle(),
        );

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SyncPermissionsCommand::class]);
        }
    }
}
