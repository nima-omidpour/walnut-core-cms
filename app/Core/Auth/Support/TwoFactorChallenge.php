<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * A sign-in whose password was right and which now waits for a two-factor code (ADR 0015).
 * The session holds who it is and until when; nobody is signed in until the code is accepted.
 * The challenge ends with a new password (an HMAC of the password hash is kept and compared).
 */
final class TwoFactorChallenge
{
    private const KEY = 'auth.two_factor_challenge';

    public static function start(Session $session, User $user): void
    {
        $session->put(self::KEY, [
            'id' => (int) $user->getKey(),
            'expires_at' => now()->addMinutes((int) config('walnut.auth.two_factor.challenge_minutes', 10))->getTimestamp(),
            'password' => self::fingerprint($user),
        ]);
    }

    /**
     * The user the challenge is for, or null when there is none, it expired, or the account
     * changed (inactive, password changed, two-factor turned off) since the password was checked.
     */
    public static function user(Session $session): ?User
    {
        $challenge = $session->get(self::KEY);

        if (! is_array($challenge) || ! is_int($challenge['id'] ?? null) || ! is_int($challenge['expires_at'] ?? null)) {
            return null;
        }

        if ($challenge['expires_at'] < now()->getTimestamp()) {
            self::clear($session);

            return null;
        }

        $user = User::query()->find($challenge['id']);

        if ($user === null
            || ! $user->is_active
            || ! $user->hasTwoFactorEnabled()
            || ! hash_equals(self::fingerprint($user), (string) ($challenge['password'] ?? ''))) {
            self::clear($session);

            return null;
        }

        return $user;
    }

    public static function clear(Session $session): void
    {
        $session->forget(self::KEY);
    }

    private static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', 'two-factor-challenge|'.$user->password, (string) config('app.key'));
    }
}
