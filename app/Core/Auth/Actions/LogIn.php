<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Exceptions\TooManyLoginAttempts;
use App\Core\Auth\Notifications\LoginCooldownNotification;
use App\Core\Auth\Support\AttemptThrottle;
use App\Core\Auth\Support\AuthActivity;
use App\Core\Auth\Support\LoginIdentifier;
use App\Core\Auth\Support\TrustedDevices;
use App\Core\Auth\Support\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Logs a user in with email or mobile and password (docs/07 "Authentication and sessions").
 *
 * - 5 attempts per minute per IP and per account; after 10 failures on one account within
 *   15 minutes a 15-minute cooldown starts and the owner is emailed. Never a permanent lock.
 * - The account limits belong to the account, not to what was typed, so another spelling of the
 *   address (or the mobile number instead of it) does not get a fresh set of attempts.
 * - A browser the owner trusted after a two-factor sign-in has limits of its own, so a stranger
 *   who keeps failing on the account cannot keep its owner out. A password reset also ends the
 *   cooldown (ResetPassword).
 * - Unknown accounts and wrong passwords get the same response and a similar response time
 *   (a dummy hash is checked), and are throttled the same way.
 * - With two-factor on (task 3.6) a right password only starts a challenge: nobody is signed
 *   in until PassTwoFactorChallenge accepts a code, unless this browser is a trusted device.
 * - On sign-in the session ID is regenerated and the session timeouts start (CompleteLogin).
 *
 * @phpstan-import-type ThrottleKeys from AttemptThrottle
 */
final class LogIn
{
    public function __construct(
        private readonly AttemptThrottle $throttle,
        private readonly Hasher $hasher,
        private readonly TrustedDevices $trustedDevices,
        private readonly CompleteLogin $completeLogin,
    ) {}

    /**
     * @return User|null the signed-in user, or null when a two-factor code is needed first
     *
     * @throws TooManyLoginAttempts when throttled or in cooldown
     * @throws ValidationException when the credentials are wrong (same message for unknown accounts)
     */
    public function handle(Request $request, string $login, #[\SensitiveParameter] string $password): ?User
    {
        $identifier = LoginIdentifier::parse($login);
        $user = $this->find($identifier);
        $trusted = $user !== null && $this->trustedDevices->trusts($request, $user);

        $keys = self::throttleKeys($user ?? $identifier, (string) $request->ip(), $trusted);
        $this->throttle->attempt($keys);

        $valid = $user !== null
            ? $this->hasher->check($password, $user->password)
            : $this->hasher->check($password, $this->dummyHash());

        // An inactive account gets the same answer as a wrong password, so this reveals nothing.
        if (! $valid || $user === null || ! $user->is_active) {
            $this->recordFailure($request, $identifier, $user, $keys);

            throw ValidationException::withMessages(['login' => [__('auth.failed')]]);
        }

        $this->throttle->succeed($keys);

        if ($this->hasher->needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        if ($user->hasTwoFactorEnabled()) {
            if (! $trusted) {
                // A fresh session ID for the challenge too, so a planted one cannot be carried over.
                $request->session()->regenerate();
                TwoFactorChallenge::start($request->session(), $user);

                return null;
            }

            return $this->completeLogin->handle($request, $user, CompleteLogin::VIA_TRUSTED_DEVICE);
        }

        return $this->completeLogin->handle($request, $user, CompleteLogin::VIA_PASSWORD);
    }

    /**
     * The limits of an account, or of what was typed when there is no such account.
     *
     * @return ThrottleKeys
     */
    public static function throttleKeys(User|LoginIdentifier $account, string $ip, bool $trusted = false): array
    {
        $key = $account instanceof User
            ? hash('sha256', 'user|'.$account->getKey())
            : $account->throttleKey();

        return AttemptThrottle::keys('login', $trusted ? $key.':trusted' : $key, $ip);
    }

    /**
     * The account with exactly this address or number. The database compares without accents, so
     * "é" finds "e"; such a match is not the account that was typed.
     */
    private function find(LoginIdentifier $identifier): ?User
    {
        if ($identifier->field === 'unknown') {
            return null;
        }

        $user = User::query()->where($identifier->field, $identifier->value)->first();

        return $user !== null && mb_strtolower((string) $user->getAttribute($identifier->field)) === $identifier->value
            ? $user
            : null;
    }

    /**
     * @param  ThrottleKeys  $keys
     */
    private function recordFailure(Request $request, LoginIdentifier $identifier, ?User $user, array $keys): void
    {
        $result = $this->throttle->recordFailure($keys);

        AuthActivity::log(AuthActivity::LOGIN_FAILED, $user, $request, [
            'login' => $identifier->value,
            'login_type' => $identifier->field,
        ]);

        if ($result['cooldown_minutes'] === null) {
            return;
        }

        AuthActivity::log(AuthActivity::LOGIN_COOLDOWN, $user, $request, [
            'login' => $identifier->value,
            'failures' => $result['failures'],
            'cooldown_minutes' => $result['cooldown_minutes'],
        ]);

        $user?->notify(new LoginCooldownNotification($result['failures'], $result['cooldown_minutes'], $request->ip()));
    }

    /**
     * A real hash to check against when the account does not exist, so both cases take
     * about the same time. Written out rather than made: making one is a second slow hash, which
     * would itself show that the account does not exist. No password has this hash.
     */
    private function dummyHash(): string
    {
        $rounds = max(4, min(31, (int) config('hashing.bcrypt.rounds', 12)));

        return sprintf('$2y$%02d$', $rounds).'walnutlogintimingequal'.str_repeat('.', 31);
    }
}
