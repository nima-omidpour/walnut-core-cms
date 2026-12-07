<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Core\Auth\Exceptions\TooManyLoginAttempts;
use Illuminate\Cache\RateLimiter;

/**
 * The sign-in limits of docs/07, shared by passwords and two-factor codes: a number of attempts
 * per minute per IP and per account, and after repeated failures on one account a cooldown
 * (never a permanent lock). Limits come from `walnut.auth.login`.
 */
final class AttemptThrottle
{
    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * @return array{ip: string, account: string, failures: string, cooldown: string}
     */
    public static function keys(string $prefix, string $account, string $ip): array
    {
        return [
            'ip' => $prefix.':ip:'.hash('sha256', $ip),
            'account' => $prefix.':account:'.$account,
            'failures' => $prefix.':failures:'.$account,
            'cooldown' => $prefix.':cooldown:'.$account,
        ];
    }

    /**
     * @param  array{ip: string, account: string, failures: string, cooldown: string}  $keys
     *
     * @throws TooManyLoginAttempts
     */
    public function ensureNotThrottled(array $keys): void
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
     * Counts a failure.
     *
     * @param  array{ip: string, account: string, failures: string, cooldown: string}  $keys
     * @return array{failures: int, cooldown_minutes: int|null} cooldown_minutes is set when this failure started a cooldown
     */
    public function recordFailure(array $keys): array
    {
        $this->limiter->hit($keys['ip'], 60);
        $this->limiter->hit($keys['account'], 60);
        $failures = $this->limiter->hit($keys['failures'], $this->setting('failure_window_minutes') * 60);

        if ($failures < $this->setting('cooldown_after_failures')) {
            return ['failures' => $failures, 'cooldown_minutes' => null];
        }

        $minutes = $this->setting('cooldown_minutes');
        $this->limiter->hit($keys['cooldown'], $minutes * 60);
        $this->limiter->clear($keys['failures']);

        return ['failures' => $failures, 'cooldown_minutes' => $minutes];
    }

    /**
     * A success clears the account's counters (not the IP's).
     *
     * @param  array{ip: string, account: string, failures: string, cooldown: string}  $keys
     */
    public function clear(array $keys): void
    {
        $this->limiter->clear($keys['account']);
        $this->limiter->clear($keys['failures']);
    }

    private function setting(string $key): int
    {
        return (int) config('walnut.auth.login.'.$key);
    }
}
