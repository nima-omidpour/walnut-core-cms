<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Modules\Console\ModuleDisableCommand;
use App\Core\Modules\Console\ModuleEnableCommand;
use App\Core\Modules\Console\ModuleListCommand;
use Illuminate\Support\ServiceProvider;

/**
 * Boots the module kernel: every enabled module in app/Modules is loaded here.
 */
final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PermissionRegistry::class);
        $this->app->singleton(ModuleKernel::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ModuleListCommand::class,
                ModuleEnableCommand::class,
                ModuleDisableCommand::class,
            ]);
        }

        $this->app->make(ModuleKernel::class)->loadEnabledModules();
    }
}
