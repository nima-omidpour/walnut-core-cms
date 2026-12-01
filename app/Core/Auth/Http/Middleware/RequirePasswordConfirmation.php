<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

/**
 * `password.confirm`: sensitive actions need a password confirmation within the last
 * `auth.password_timeout` seconds (15 minutes). Otherwise the API answers 423 and the admin
 * shows a confirm-password dialog, then retries (docs/04, docs/07).
 */
final class RequirePasswordConfirmation
{
    public function handle(Request $request, Closure $next, ?string $seconds = null): Response
    {
        $timeout = $seconds !== null ? (int) $seconds : (int) config('auth.password_timeout', 900);
        $confirmedAt = $request->hasSession()
            ? (int) $request->session()->get('auth.password_confirmed_at', 0)
            : 0;

        if (Date::now()->getTimestamp() - $confirmedAt > $timeout) {
            return new JsonResponse([
                'message' => __('Please confirm your password to continue.'),
                'code' => 'password_confirmation_required',
            ], 423);
        }

        return $next($request);
    }
}
