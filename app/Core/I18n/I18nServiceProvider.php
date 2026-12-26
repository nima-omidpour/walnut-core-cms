<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\I18n\Http\Middleware\SetSiteLocale;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/** The site's languages (ADR 0020). Before the modules, which may register localized routes. */
final class I18nServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteLanguages::class);
        $this->app->scoped(LanguageLinks::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('site.locale', SetSiteLocale::class);

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
