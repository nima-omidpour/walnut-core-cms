<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Middleware;

use App\Core\Installer\Installation;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware: until the site is installed, every page sends the visitor to /install and
 * the API answers 503. Once installed it costs one file check per request.
 */
final class RedirectToInstaller
{
    public function __construct(private readonly Installation $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->installation->isInstalled() || $request->is('install', 'install/*', 'up')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return new JsonResponse([
                'message' => __('This site is not installed yet.'),
                'code' => 'not_installed',
            ], 503);
        }

        return redirect()->to($request->getSchemeAndHttpHost().$request->getBaseUrl().'/install');
    }
}
