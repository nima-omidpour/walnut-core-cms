<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

/**
 * Trusts only the proxies listed in `walnut.trusted_proxies` (env TRUSTED_PROXIES).
 * With none listed, X-Forwarded-* headers are ignored, so a visitor cannot fake their IP
 * to get around rate limits or pollute logs.
 *
 * Even from a trusted proxy only the client's address and the scheme are read. A CDN passes on
 * X-Forwarded-Prefix, -Host and -Port as the visitor sent them, and they would end up in links.
 */
final class TrustConfiguredProxies extends TrustProxies
{
    /** @var int */
    protected $headers = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO;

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
