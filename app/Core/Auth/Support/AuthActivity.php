<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Writes authentication events to the activity log (log name "auth").
 * Never logs passwords, tokens or session IDs.
 */
final class AuthActivity
{
    public const LOG_NAME = 'auth';

    public const LOGIN = 'login';

    public const LOGIN_FAILED = 'login_failed';

    public const LOGIN_COOLDOWN = 'login_cooldown';

    public const LOGOUT = 'logout';

    public const SESSION_EXPIRED = 'session_expired';

    public const PASSWORD_RESET = 'password_reset';

    public const PASSWORD_CONFIRMED = 'password_confirmed';

    /** Two-factor authentication (task 3.6). Never with the code, secret or recovery codes. */
    public const TWO_FACTOR_FAILED = 'two_factor_failed';

    public const TWO_FACTOR_COOLDOWN = 'two_factor_cooldown';

    public const TWO_FACTOR_ENABLED = 'two_factor_enabled';

    public const TWO_FACTOR_DISABLED = 'two_factor_disabled';

    public const TWO_FACTOR_RECOVERY_CODES = 'two_factor_recovery_codes';

    public const TWO_FACTOR_RECOVERY_USED = 'two_factor_recovery_used';

    /**
     * @param  array<string, mixed>  $properties  extra context; never secrets
     */
    public static function log(string $event, ?User $user, Request $request, array $properties = []): void
    {
        $logger = activity(self::LOG_NAME)
            ->event($event)
            ->withProperties([
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                ...$properties,
            ]);

        if ($user !== null) {
            $logger->causedBy($user)->performedOn($user);
        }

        $logger->log($event);
    }
}
