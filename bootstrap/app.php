<?php

use App\Core\Api\Exceptions\ApiExceptionRenderer;
use App\Core\Auth\Http\Middleware\EnforceSessionTimeouts;
use App\Core\Auth\Http\Middleware\RequirePasswordConfirmation;
use App\Core\Auth\Http\Middleware\RequireTwoFactorSetup;
use App\Core\Auth\Http\Middleware\TrustConfiguredProxies;
use App\Core\Forms\Http\FormTooLargePage;
use App\Core\Installer\Http\Middleware\RedirectToInstaller;
use App\Core\Security\Http\Middleware\ForceHttps;
use App\Core\Security\Http\Middleware\RedirectToCanonicalHost;
use App\Core\Security\Http\Middleware\SecurityHeaders;
use App\Core\Site\Http\Middleware\ShowMaintenancePage;
use App\Core\Site\Http\NotFoundPage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Until the site is installed, pages go to /install and the API answers 503 (task 2.1).
        $middleware->prepend(RedirectToInstaller::class);

        // Sanctum SPA cookie auth for /api routes called from the site's own host.
        $middleware->statefulApi();

        // Idle (60 min) and absolute (12 h) session timeouts.
        $middleware->web(append: [EnforceSessionTimeouts::class]);
        $middleware->api(append: [EnforceSessionTimeouts::class]);

        // Sensitive actions need a recent password confirmation; the API answers 423.
        $middleware->alias([
            'password.confirm' => RequirePasswordConfirmation::class,
            // A role that requires two-factor blocks the admin API until it is set up (task 3.6).
            'two-factor.setup' => RequireTwoFactorSetup::class,
            // Public site routes only (routes/web.php): the maintenance page for visitors.
            'site.maintenance' => ShowMaintenancePage::class,
        ]);

        // Only proxies listed in TRUSTED_PROXIES may set X-Forwarded-* headers.
        $middleware->replace(TrustProxies::class, TrustConfiguredProxies::class);

        // Only the APP_URL host (and its subdomains) is accepted as Host header in production.
        $middleware->trustHosts();

        // Security headers, admin and public CSP and HSTS on every response, installer redirects
        // included, so outermost; the force-HTTPS redirect after the proxies are trusted (task 2.5).
        $middleware->prepend(SecurityHeaders::class);
        $middleware->append(RedirectToCanonicalHost::class);
        $middleware->append(ForceHttps::class);

        // The admin SPA handles the login screen.
        $middleware->redirectGuestsTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => ApiExceptionRenderer::applies($request),
        );

        // One error format with machine codes for the admin API (docs/04); never a stack trace
        // unless APP_DEBUG is on.
        $exceptions->render(fn (Throwable $e, Request $request) => ApiExceptionRenderer::render($e, $request));

        // Everywhere else a 404 is the theme's own "not found" page (task 1.15).
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => NotFoundPage::render($e, $request));

        $exceptions->render(fn (PostTooLargeException $e, Request $request) => FormTooLargePage::render($e, $request));
    })->create();
