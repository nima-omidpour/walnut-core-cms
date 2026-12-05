<?php

declare(strict_types=1);

namespace App\Core\Navigation;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Modules\PermissionRegistry;
use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Policies\MenuPolicy;
use App\Core\Navigation\Support\MenuLinks;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Menus (task 1.13): the menus.manage permission and policy, the admin API, and the links the
 * theme shows in each menu location (through the `theme.menu_items` filter).
 */
final class NavigationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request (and per queued job), so menus read once are not read again.
        $this->app->scoped(MenuLinks::class);
    }

    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Navigation', MenuPolicy::PERMISSIONS);

        Gate::policy(Menu::class, MenuPolicy::class);

        $this->app->make(HookManager::class)->filter(
            CoreHooks::THEME_MENU_ITEMS,
            fn (mixed $items, string $location): mixed => $this->app->make(MenuLinks::class)->filter($items, $location),
        );

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
