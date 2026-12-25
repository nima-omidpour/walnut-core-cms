<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Core\Auth\Exceptions\TooManyLoginAttempts;
use App\Core\Security\ClientAddress;
use Illuminate\Cache\RateLimiter;

/**
 * The sign-in limits of docs/07, shared by passwords and two-factor codes: a number of attempts
 * per minute per IP and per account, and after repeated failures on one account a cooldown
 * (never a permanent lock). Limits come from `walnut.auth.login`.
 *
 * An attempt is counted before the password or code is checked, so requests sent at the same
 * moment cannot all pass the check before the first one is counted.
 *
 * @phpstan-type ThrottleKeys array{ip: string, account: string, failures: string, daily: string, cooldown: string}
 */
final class AttemptThrottle
{
    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * @return ThrottleKeys
     */
    public static function keys(string $prefix, string $account, string $ip): array
    {
        return [
            'ip' => $prefix.':ip:'.hash('sha256', ClientAddress::rateKey($ip)),
            'account' => $prefix.':account:'.$account,
            'failures' => $prefix.':failures:'.$account,
            'daily' => $prefix.':daily:'.$account,
            'cooldown' => $prefix.':cooldown:'.$account,
        ];
    }

    /**
     * Counts one attempt, or refuses it. Call it before checking the password or code.
     *
     * @param  ThrottleKeys  $keys
     *
     * @throws TooManyLoginAttempts
     */
    public function attempt(array $keys): void
    {
        if ($this->limiter->tooManyAttempts($keys['cooldown'], 1)) {
            throw new TooManyLoginAttempts($this->limiter->availableIn($keys['cooldown']));
        }

        $max = $this->setting('login.max_attempts_per_minute');

        if ($this->limiter->hit($keys['ip'], 60) > $max) {
            throw new TooManyLoginAttempts($this->limiter->availableIn($keys['ip']));
        }
        if ($this->limiter->hit($keys['account'], 60) > $max) {
            // Nothing was checked, so the address is not charged for it.
            $this->limiter->decrement($keys['ip'], 60);

            throw new TooManyLoginAttempts($this->limiter->availableIn($keys['account']));
        }
    }

    /**
     * Counts a failure of an attempt that attempt() let through.
     *
     * With `$daily`, failures are also counted over 24 hours, and a success does not clear that
     * count: a six-digit code can be guessed by someone patient enough to wait out every short
     * cooldown (`walnut.auth.two_factor`).
     *
     * @param  ThrottleKeys  $keys
     * @return array{failures: int, cooldown_minutes: int|null} cooldown_minutes is set when this failure started a cooldown
     */
    public function recordFailure(array $keys, bool $daily = false): array
    {
        $failures = $this->limiter->hit($keys['failures'], $this->setting('login.failure_window_minutes') * 60);

        if ($daily) {
            $today = $this->limiter->hit($keys['daily'], 24 * 60 * 60);
            if ($today >= $this->setting('two_factor.failures_per_day')) {
                return $this->coolDown($keys, $today, $this->setting('two_factor.daily_cooldown_minutes'));
            }
        }

        if ($failures < $this->setting('login.cooldown_after_failures')) {
            return ['failures' => $failures, 'cooldown_minutes' => null];
        }

        return $this->coolDown($keys, $failures, $this->setting('login.cooldown_minutes'));
    }

    /**
     * After a success: the attempt no longer counts against the address, and the account's short
     * counters start again.
     *
     * @param  ThrottleKeys  $keys
     */
    public function succeed(array $keys): void
    {
        $this->limiter->decrement($keys['ip'], 60);
        $this->limiter->clear($keys['account']);
        $this->limiter->clear($keys['failures']);
    }

    /**
     * Ends the account's limits and cooldown (its owner has just proved who they are another way).
     *
     * @param  ThrottleKeys  $keys
     */
    public function release(array $keys): void
    {
        $this->limiter->clear($keys['account']);
        $this->limiter->clear($keys['failures']);
        $this->limiter->clear($keys['cooldown']);
    }

    /**
     * @param  ThrottleKeys  $keys
     * @return array{failures: int, cooldown_minutes: int}
     */
    private function coolDown(array $keys, int $failures, int $minutes): array
    {
        $this->limiter->hit($keys['cooldown'], $minutes * 60);
        $this->limiter->clear($keys['failures']);

        return ['failures' => $failures, 'cooldown_minutes' => $minutes];
    }

    private function setting(string $key): int
    {
        return (int) config('walnut.auth.'.$key);
    }
}
