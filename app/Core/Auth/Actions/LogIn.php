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
 * - Unknown accounts and wrong passwords get the same response and a similar response time
 *   (a dummy hash is checked), and are throttled the same way.
 * - With two-factor on (task 3.6) a right password only starts a challenge: nobody is signed
 *   in until PassTwoFactorChallenge accepts a code, unless this browser is a trusted device.
 * - On sign-in the session ID is regenerated and the session timeouts start (CompleteLogin).
 */
final class LogIn
{
    private static ?string $dummyHash = null;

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
        $keys = AttemptThrottle::keys('login', $identifier->throttleKey(), (string) $request->ip());

        $this->throttle->ensureNotThrottled($keys);

        $user = $identifier->field === 'unknown'
            ? null
            : User::query()->where($identifier->field, $identifier->value)->first();

        $valid = $user !== null
            ? $this->hasher->check($password, $user->password)
            : $this->hasher->check($password, $this->dummyHash());

        // An inactive account gets the same answer as a wrong password, so this reveals nothing.
        if (! $valid || $user === null || ! $user->is_active) {
            $this->recordFailure($request, $identifier, $user, $keys);

            throw ValidationException::withMessages(['login' => [__('auth.failed')]]);
        }

        $this->throttle->clear($keys);

        if ($this->hasher->needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        if ($user->hasTwoFactorEnabled()) {
            if (! $this->trustedDevices->trusts($request, $user)) {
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
     * @param  array{ip: string, account: string, failures: string, cooldown: string}  $keys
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
     * about the same time.
     */
    private function dummyHash(): string
    {
        return self::$dummyHash ??= $this->hasher->make('walnut-login-timing-equaliser');
    }
}
