<?php

declare(strict_types=1);

namespace App\Core\PageCache\Http\Middleware;

use App\Core\Auth\Http\Middleware\EnforceSessionTimeouts;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public site routes only (task 1.19, docs/07): a visitor without a session cookie or a
 * remember-me cookie gets no session, so the page sets no cookie and can enter the guest page
 * cache. Anyone else (a signed-in user, or someone who visited the admin) gets the usual
 * session middleware. The public site has no forms that post, so no CSRF token is needed here.
 */
final class StartSessionIfResumed
{
    /** The session middleware the `web` group runs, which public routes run only through here. */
    public const SESSION_MIDDLEWARE = [
        StartSession::class,
        ShareErrorsFromSession::class,
        EnforceSessionTimeouts::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::resumes($request)) {
            return $next($request);
        }

        /** @var Response $response */
        $response = (new Pipeline($this->container))
            ->send($request)
            ->through(self::SESSION_MIDDLEWARE)
            ->then($next);

        return $response;
    }

    /** Whether the request carries a session or remember-me cookie. */
    public static function resumes(Request $request): bool
    {
        if ($request->cookies->has((string) config('session.cookie'))) {
            return true;
        }
        foreach (array_keys($request->cookies->all()) as $name) {
            if (str_starts_with((string) $name, 'remember_')) {
                return true;
            }
        }

        return false;
    }
}
