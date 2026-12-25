<?php

declare(strict_types=1);

namespace App\Core\Security;

/**
 * The address to count rate limits by. An IPv6 customer gets at least a /64 network and can send
 * every request from another address in it, so those are counted as one.
 */
final class ClientAddress
{
    public static function rateKey(?string $ip): string
    {
        $packed = $ip === null ? false : @inet_pton($ip);
        if ($packed === false) {
            return 'unknown';
        }
        if (strlen($packed) !== 16) {
            return (string) $ip;
        }
        // ::ffff:1.2.3.4 is an IPv4 address.
        if (str_starts_with($packed, str_repeat("\0", 10)."\xFF\xFF")) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
