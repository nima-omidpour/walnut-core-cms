<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-role enforcement of two-factor authentication (task 3.6): a signed-in user with a role
 * that requires it, and who has not set it up, can only reach the routes that set it up (and
 * /me). Everything else answers 403 with `code: two_factor_setup_required`; the admin then
 * shows its setup screen. Part of every /api/admin/v1 route (AdminApi).
 */
final class RequireTwoFactorSetup
{
    /** Route names that stay open, so the setup can be done. */
    private const ALLOWED = [
        'admin.api.me',
        'admin.api.two-factor.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User
            && ! $user->hasTwoFactorEnabled()
            && ! $request->routeIs(...self::ALLOWED)
            && $user->requiresTwoFactor()) {
            return new JsonResponse([
                'message' => __('Set up two-factor authentication to continue.'),
                'code' => 'two_factor_setup_required',
            ], 403);
        }

        return $next($request);
    }
}
