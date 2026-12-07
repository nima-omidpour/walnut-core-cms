<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Modules\PermissionRegistry;
use App\Core\Themes\Console\ThemePublishCommand;
use App\Core\Themes\Policies\ThemePolicy;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;

/**
 * Loads the active theme for the public site (ADR 0005).
 */
final class ThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ThemeRepository::class);
        $this->app->singleton(ThemeOptions::class);
        $this->app->singleton(MenuLocationRegistry::class);
        $this->app->singleton(ThemeManager::class);
        // Scoped: read once per request or queued job, so a long-running worker sees new settings.
        $this->app->scoped(SiteDetails::class);
    }

    public function boot(ThemeManager $themes): void
    {
        $themes->boot();

        $this->app->make(PermissionRegistry::class)->register('Appearance', ThemePolicy::PERMISSIONS);
        Gate::define('themes.manage', fn (User $user): bool => $this->app->make(ThemePolicy::class)->manage($user));

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }

        // Every theme template (and the core fallbacks) gets $theme and $site.
        ViewFacade::composer(ThemeManager::VIEW_NAMESPACE.'::*', function (View $view): void {
            $view->with('theme', $this->app->make(ThemeView::class));
            $view->with('site', $this->app->make(SiteDetails::class)->get());
        });

        // The admin shell shows the site name (tab title, the editor's search preview).
        ViewFacade::composer('admin.shell', function (View $view): void {
            $view->with('siteName', $this->app->make(SiteDetails::class)->get()['name']);
        });

        if ($this->app->runningInConsole()) {
            $this->commands([ThemePublishCommand::class]);
        }
    }
}
