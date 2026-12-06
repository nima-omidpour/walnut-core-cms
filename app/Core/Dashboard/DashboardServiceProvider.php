<?php

declare(strict_types=1);

namespace App\Core\Dashboard;

use App\Core\Dashboard\Policies\DashboardPolicy;
use App\Core\Dashboard\Widgets\DraftsWidget;
use App\Core\Dashboard\Widgets\HealthWidget;
use App\Core\Dashboard\Widgets\NeedsActionWidget;
use App\Core\Dashboard\Widgets\QuickDraftWidget;
use App\Core\Dashboard\Widgets\ScheduledWidget;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * The dashboard (task 1.21): the card registry and the core cards. A module adds its own cards
 * with `$this->app->make(DashboardWidgets::class)->register(new MyWidget)` in its provider's
 * `boot()`, and registers the React component of the same key in the admin.
 */
final class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DashboardWidgets::class);
    }

    public function boot(): void
    {
        Gate::policy(DashboardWidgets::class, DashboardPolicy::class);

        $widgets = $this->app->make(DashboardWidgets::class);
        foreach ([DraftsWidget::class, NeedsActionWidget::class, ScheduledWidget::class, HealthWidget::class, QuickDraftWidget::class] as $widget) {
            $widgets->register($this->app->make($widget));
        }

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
