<?php

declare(strict_types=1);

namespace App\Core\I18n;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * Registers public routes once for the main language and once under the prefix of every additional
 * language (`/ar/...`, named `ar.<name>`). All languages are registered, on or off, because
 * routes may be cached; `site.locale` answers 404 for one that is off. Modules use it for their
 * own public routes:
 *
 *     SiteRoutes::localized(function (): void {
 *         Route::get('/projects/map', ProjectMapController::class)->name('projects.map');
 *     });
 */
final class SiteRoutes
{
    /**
     * @param  Closure(): void  $routes
     */
    public static function localized(Closure $routes): void
    {
        // The prefixed ones first: the main language's `/{prefix}/{slug}` would match `/ar/about`.
        foreach (Locale::additional() as $locale) {
            Route::prefix($locale->value)
                ->name($locale->value.'.')
                ->middleware('site.locale:'.$locale->value)
                ->group($routes);
        }

        $routes();
    }

    /** The name of a localized route in the language of the page being shown. */
    public static function name(string $name): string
    {
        $locale = SiteLanguages::current();

        return $locale->isDefault() ? $name : $locale->value.'.'.$name;
    }
}
