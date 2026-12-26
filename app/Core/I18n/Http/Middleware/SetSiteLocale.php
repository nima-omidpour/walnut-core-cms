<?php

declare(strict_types=1);

namespace App\Core\I18n\Http\Middleware;

use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use App\Core\I18n\SiteRoutes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * `site.locale:ar` on the public routes of an additional language ({@see SiteRoutes}): shows the
 * page in that language, or a 404 while the language is switched off.
 */
final class SetSiteLocale
{
    public function __construct(private readonly SiteLanguages $languages) {}

    public function handle(Request $request, Closure $next, string $code): Response
    {
        $locale = Locale::tryFrom($code);
        if ($locale === null || ! $this->languages->isEnabled($locale)) {
            throw new NotFoundHttpException;
        }

        app()->setLocale($locale->value);

        return $next($request);
    }
}
