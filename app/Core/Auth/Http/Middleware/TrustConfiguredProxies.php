<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * Trusts only the proxies listed in `walnut.trusted_proxies` (env TRUSTED_PROXIES).
 * With none listed, X-Forwarded-* headers are ignored, so a visitor cannot fake their IP
 * to get around rate limits or pollute logs.
 */
final class TrustConfiguredProxies extends TrustProxies
{
    /**
     * @return array<int, string>|string|null
     */
    protected function proxies()
    {
        $configured = config('walnut.trusted_proxies', []);

        if (is_array($configured) && $configured !== []) {
            return array_values(array_map('strval', $configured));
        }

        return parent::proxies();
    }
}
