<?php

declare(strict_types=1);

namespace App\Core\Backups;

use App\Core\Backups\Console\BackupCommand;
use App\Core\Backups\Policies\BackupPolicy;
use App\Core\Modules\PermissionRegistry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Backups (task 2.7, ADR 0011): the backups.* permissions and abilities, the admin API, and the
 * `walnut:backup` command. The daily run and the health check are in routes/console.php and the
 * dashboard's HealthWidget.
 */
final class BackupsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('System', BackupPolicy::PERMISSIONS);

        Gate::define('backups.view', fn (User $user): bool => $this->app->make(BackupPolicy::class)->viewAny($user));
        Gate::define('backups.create', fn (User $user): bool => $this->app->make(BackupPolicy::class)->create($user));
        Gate::define('backups.download', fn (User $user): bool => $this->app->make(BackupPolicy::class)->download($user));

        if ($this->app->runningInConsole()) {
            $this->commands([BackupCommand::class]);
        }

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
