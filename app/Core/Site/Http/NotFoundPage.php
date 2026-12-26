<?php

declare(strict_types=1);

namespace App\Core\Site\Http;

use App\Core\Api\Exceptions\ApiExceptionRenderer;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use App\Core\Redirects\Actions\FollowRedirect;
use App\Core\Redirects\Actions\LogNotFound;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Handles 404s outside the admin and its API. A saved redirect for the path wins (task 1.17);
 * otherwise the path is counted in the 404 log and the active theme's `theme::404` page (a search
 * form and a link home) is shown. If the theme cannot render, Laravel's plain error page is used
 * instead. Redirect and log failures (say, a missing table before migrating) never stop the page.
 */
final class NotFoundPage
{
    public static function render(NotFoundHttpException $e, Request $request): ?Response
    {
        if (ApiExceptionRenderer::applies($request)) {
            return null;
        }

        try {
            $redirect = app(FollowRedirect::class)->handle($request);
            if ($redirect !== null) {
                return $redirect;
            }
            app(LogNotFound::class)->handle($request);
        } catch (Throwable $error) {
            Log::warning('The redirect lookup or 404 log failed.', ['error' => $error->getMessage()]);
        }

        try {
            // An address under `/ar/` that no route matched has not set its language yet.
            $locale = Locale::tryFrom((string) $request->segment(1));
            if ($locale !== null && app(SiteLanguages::class)->isEnabled($locale)) {
                app()->setLocale($locale->value);
            }

            return response()->view('theme::404', [], 404);
        } catch (Throwable $error) {
            Log::warning('The theme 404 page could not be rendered.', ['error' => $error->getMessage()]);

            return null;
        }
    }
}
