<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Exceptions\TooManyLoginAttempts;
use App\Core\Auth\Notifications\LoginCooldownNotification;
use App\Core\Auth\Support\AuthActivity;
use App\Core\Auth\Support\LoginIdentifier;
use App\Core\Auth\Support\SessionTimeouts;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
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
 * - The session ID is regenerated and the session timeouts start.
 */
final class LogIn
{
    private static ?string $dummyHash = null;

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Hasher $hasher,
        private readonly AuthFactory $auth,
    ) {}

    /**
     * @throws TooManyLoginAttempts when throttled or in cooldown
     * @throws ValidationException when the credentials are wrong (same message for unknown accounts)
     */
    public function handle(Request $request, string $login, #[\SensitiveParameter] string $password): User
    {
        $identifier = LoginIdentifier::parse($login);
        $keys = $this->keys($identifier, (string) $request->ip());

        $this->ensureNotThrottled($keys);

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

        $this->limiter->clear($keys['account']);
        $this->limiter->clear($keys['failures']);

        $this->auth->guard('web')->login($user);
        $request->session()->regenerate();
        SessionTimeouts::start($request->session());

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        if ($this->hasher->needsRehash($user->password)) {
            $user->forceFill(['password' => $password]);
        }

        $user->save();

        AuthActivity::log(AuthActivity::LOGIN, $user, $request);

        return $user;
    }

    /**
     * @param  array{ip: string, account: string, failures: string, cooldown: string}  $keys
     */
    private function ensureNotThrottled(array $keys): void
    {
        if ($this->limiter->tooManyAttempts($keys['cooldown'], 1)) {
            throw new TooManyLoginAttempts($this->limiter->availableIn($keys['cooldown']));
        }

        $max = $this->setting('max_attempts_per_minute');

        foreach (['ip', 'account'] as $name) {
            if ($this->limiter->tooManyAttempts($keys[$name], $max)) {
                throw new TooManyLoginAttempts($this->limiter->availableIn($keys[$name]));
            }
        }
    }

    /**
     * @param  array{ip: string, account: string, failures: string, cooldown: string}  $keys
     */
    private function recordFailure(Request $request, LoginIdentifier $identifier, ?User $user, array $keys): void
    {
        $this->limiter->hit($keys['ip'], 60);
        $this->limiter->hit($keys['account'], 60);
        $failures = $this->limiter->hit($keys['failures'], $this->setting('failure_window_minutes') * 60);

        AuthActivity::log(AuthActivity::LOGIN_FAILED, $user, $request, [
            'login' => $identifier->value,
            'login_type' => $identifier->field,
        ]);

        if ($failures < $this->setting('cooldown_after_failures')) {
            return;
        }

        $cooldownMinutes = $this->setting('cooldown_minutes');
        $this->limiter->hit($keys['cooldown'], $cooldownMinutes * 60);
        $this->limiter->clear($keys['failures']);

        AuthActivity::log(AuthActivity::LOGIN_COOLDOWN, $user, $request, [
            'login' => $identifier->value,
            'failures' => $failures,
            'cooldown_minutes' => $cooldownMinutes,
        ]);

        $user?->notify(new LoginCooldownNotification($failures, $cooldownMinutes, $request->ip()));
    }

    /**
     * @return array{ip: string, account: string, failures: string, cooldown: string}
     */
    private function keys(LoginIdentifier $identifier, string $ip): array
    {
        $account = $identifier->throttleKey();

        return [
            'ip' => 'login:ip:'.hash('sha256', $ip),
            'account' => 'login:account:'.$account,
            'failures' => 'login:failures:'.$account,
            'cooldown' => 'login:cooldown:'.$account,
        ];
    }

    private function setting(string $key): int
    {
        return (int) config('walnut.auth.login.'.$key);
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
