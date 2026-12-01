<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Date;

/**
 * Idle and absolute session timeouts (docs/07): 60 minutes without a request, or 12 hours
 * after login, whichever comes first. Both are configurable in config/walnut.php.
 */
final class SessionTimeouts
{
    public const AUTHENTICATED_AT = 'auth.authenticated_at';

    public const LAST_ACTIVITY_AT = 'auth.last_activity_at';

    public static function start(Session $session): void
    {
        $now = self::now();
        $session->put(self::AUTHENTICATED_AT, $now);
        $session->put(self::LAST_ACTIVITY_AT, $now);
    }

    public static function touch(Session $session): void
    {
        $session->put(self::LAST_ACTIVITY_AT, self::now());
    }

    public static function isTracked(Session $session): bool
    {
        return $session->has(self::AUTHENTICATED_AT);
    }

    public static function hasExpired(Session $session, int $idleMinutes, int $absoluteMinutes): bool
    {
        $now = self::now();
        $authenticatedAt = (int) $session->get(self::AUTHENTICATED_AT, $now);
        $lastActivityAt = (int) $session->get(self::LAST_ACTIVITY_AT, $now);

        return $now - $lastActivityAt > $idleMinutes * 60
            || $now - $authenticatedAt > $absoluteMinutes * 60;
    }

    /**
     * Laravel's clock (not time()), so it follows Carbon test time.
     */
    private static function now(): int
    {
        return Date::now()->getTimestamp();
    }
}
