<?php

declare(strict_types=1);

namespace App\Core\Api;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * The /api/admin/v1 route group (docs/04). Every admin endpoint is registered through here so
 * it gets the same prefix, route-name prefix, Sanctum session auth and rate limit:
 *
 *     AdminApi::routes(function (): void {
 *         Route::get('entries', ...)->middleware('can:viewAny,'.Entry::class)->name('entries.index');
 *     });
 *
 * Each route still needs its own `can:` middleware and a row in tests/Support/PermissionMatrix.php.
 */
final class AdminApi
{
    public const PREFIX = 'api/admin/v1';

    public const NAME = 'admin.api.';

    public const RATE_LIMITER = 'admin-api';

    /**
     * @return list<string>
     */
    public static function middleware(): array
    {
        // two-factor.setup: a role that requires two-factor blocks the API until it is set up.
        return ['api', 'auth:sanctum', 'two-factor.setup', 'throttle:'.self::RATE_LIMITER];
    }

    public static function routes(Closure $routes): void
    {
        Route::middleware(self::middleware())
            ->prefix(self::PREFIX)
            ->name(self::NAME)
            ->group($routes);
    }
}
