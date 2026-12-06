<?php

declare(strict_types=1);

namespace App\Core\Security\Http\Middleware;

use App\Core\Installer\Installation;
use App\Core\Settings\Groups\SecuritySettings;
use App\Core\Settings\SettingsManager;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * With the `security.force_https` setting on, plain-HTTP requests are redirected to HTTPS
 * (docs/07, task 2.5): 301 for GET and HEAD, 308 for anything else so the method and body are
 * kept. Appended to the global middleware, so it runs after TrustConfiguredProxies: behind a CDN
 * that terminates TLS, the request counts as HTTPS only through a trusted X-Forwarded-Proto,
 * and the setting cannot be switched on before that works (SecuritySettings), so it never loops.
 */
final class ForceHttps
{
    public function __construct(
        private readonly Installation $installation,
        private readonly SettingsManager $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! $request->isSecure()
            && $this->installation->isInstalled()
            && $this->settings->get(SecuritySettings::name(), 'force_https') === true
        ) {
            return new RedirectResponse(
                'https://'.$request->getHttpHost().$request->getRequestUri(),
                $request->isMethodSafe() ? 301 : 308,
            );
        }

        return $next($request);
    }
}
