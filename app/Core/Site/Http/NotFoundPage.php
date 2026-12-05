<?php

declare(strict_types=1);

namespace App\Core\Site\Http;

use App\Core\Api\Exceptions\ApiExceptionRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Renders 404s outside the admin and its API with the active theme's `theme::404` page (a search
 * form and a link home). If the theme cannot render, Laravel's plain error page is used instead.
 */
final class NotFoundPage
{
    public static function render(NotFoundHttpException $e, Request $request): ?Response
    {
        if (ApiExceptionRenderer::applies($request)) {
            return null;
        }

        try {
            return response()->view('theme::404', [], 404);
        } catch (Throwable $error) {
            Log::warning('The theme 404 page could not be rendered.', ['error' => $error->getMessage()]);

            return null;
        }
    }
}
