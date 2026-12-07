<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * "Trust this device" after a two-factor sign-in (docs/07, ADR 0015): a cookie that lets the
 * same browser skip the code for 30 days.
 *
 * The value is `user id|expiry|signature`. The signature is an HMAC (APP_KEY) over the id, the
 * expiry, the password hash and the time two-factor was confirmed, so the cookie stops working
 * when it expires, when the password changes and when two-factor is turned off or set up again.
 * The web middleware encrypts the cookie as well. One cookie per account, so people sharing a
 * browser do not replace each other's; it is only sent to /admin.
 */
final class TrustedDevices
{
    public const PATH = '/admin';

    public function trusts(Request $request, User $user): bool
    {
        $value = $request->cookie($this->name($user));

        if (! is_string($value)) {
            return false;
        }

        $parts = explode('|', $value);

        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return false;
        }

        [$id, $expires, $signature] = $parts;

        return (int) $id === (int) $user->getKey()
            && (int) $expires > now()->getTimestamp()
            && hash_equals($this->signature($user, (int) $expires), $signature);
    }

    /**
     * Sends the cookie with the response (queued; the web group adds it).
     */
    public function trust(User $user): void
    {
        $days = (int) config('walnut.auth.two_factor.trusted_device_days', 30);
        $expires = now()->addDays($days)->getTimestamp();

        Cookie::queue($this->make(
            $this->name($user),
            $user->getKey().'|'.$expires.'|'.$this->signature($user, $expires),
            $days * 24 * 60,
        ));
    }

    public function forget(User $user): void
    {
        Cookie::queue($this->make($this->name($user), '', -2628000));
    }

    private function make(string $name, string $value, int $minutes): SymfonyCookie
    {
        return Cookie::make(
            $name,
            $value,
            $minutes,
            self::PATH,
            config('session.domain'),
            config('session.secure'),
            true,
            false,
            'lax',
        );
    }

    private function name(User $user): string
    {
        return 'walnut_trusted_'.substr(hash_hmac('sha256', 'trusted-device-name|'.$user->getKey(), $this->key()), 0, 16);
    }

    private function signature(User $user, int $expires): string
    {
        return hash_hmac('sha256', implode('|', [
            'trusted-device',
            $user->getKey(),
            $expires,
            $user->password,
            $user->two_factor_confirmed_at?->getTimestamp() ?? '',
        ]), $this->key());
    }

    private function key(): string
    {
        return (string) config('app.key');
    }
}
