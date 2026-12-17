<?php

declare(strict_types=1);

namespace App\Core\Security\Http\Middleware;

use App\Core\Installer\Installation;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production a request for any host other than the APP_URL host (the `www` twin, for example,
 * which TrustHosts lets through as a subdomain) is redirected to APP_URL with the same path and
 * query: 301 for GET and HEAD, 308 for anything else so the method and body are kept.
 *
 * Without it the site answers on both hosts but every asset URL is built from APP_URL, so on the
 * other host the theme's `<script type="module">` is a cross-origin request that the browser blocks
 * (module scripts need CORS), and nothing that depends on JavaScript runs. It also keeps search
 * engines from indexing two copies of every page. Runs before ForceHttps so the visitor gets one
 * redirect, straight to the final address.
 */
final class RedirectToCanonicalHost
{
    public function __construct(private readonly Installation $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        $root = rtrim((string) config('app.url'), '/');
        $target = parse_url($root);
        $host = is_array($target) ? strtolower((string) ($target['host'] ?? '')) : '';

        if (
            $host !== ''
            && app()->isProduction()
            && ! $request->is('up')
            && strtolower($request->getHost()) !== $host
            && $this->installation->isInstalled()
        ) {
            return new RedirectResponse(
                $root.$request->getRequestUri(),
                $request->isMethodSafe() ? 301 : 308,
            );
        }

        return $next($request);
    }
}
