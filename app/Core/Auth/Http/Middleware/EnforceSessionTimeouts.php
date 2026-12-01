<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Middleware;

use App\Core\Auth\Support\AuthActivity;
use App\Core\Auth\Support\SessionTimeouts;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends a logged-in session after the idle timeout (no request for 60 minutes) or the
 * absolute timeout (12 hours after login). Admin and API requests then get a 401 with
 * code "session_expired"; a public page simply continues as a guest.
 */
final class EnforceSessionTimeouts
{
    public function __construct(private readonly AuthFactory $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $guard = $this->auth->guard('web');

        if (! $guard->check()) {
            return $next($request);
        }

        $session = $request->session();

        // A user deactivated while signed in is signed out on their next request, whatever the
        // session driver is.
        $user = $guard->user();
        $inactive = $user instanceof User && ! $user->is_active;

        if (! $inactive && ! SessionTimeouts::isTracked($session)) {
            // Sessions that existed before timeouts were tracked start their clock now.
            SessionTimeouts::start($session);

            return $next($request);
        }

        $expired = $inactive || SessionTimeouts::hasExpired(
            $session,
            (int) config('walnut.auth.idle_timeout', 60),
            (int) config('walnut.auth.absolute_timeout', 720),
        );

        if (! $expired) {
            SessionTimeouts::touch($session);

            return $next($request);
        }

        if ($user instanceof User) {
            AuthActivity::log(AuthActivity::SESSION_EXPIRED, $user, $request, $inactive ? ['reason' => 'inactive'] : []);
        }

        $guard->logout();
        $session->invalidate();
        $session->regenerateToken();

        if ($request->expectsJson() || $request->is('admin', 'admin/*', 'api/*')) {
            return new JsonResponse([
                'message' => __('Your session has expired. Please sign in again.'),
                'code' => 'session_expired',
            ], 401);
        }

        return $next($request);
    }
}
