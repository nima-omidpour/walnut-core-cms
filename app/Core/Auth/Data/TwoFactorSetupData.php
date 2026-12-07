<?php

declare(strict_types=1);

namespace App\Core\Auth\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A started two-factor setup: the secret to type into an authenticator app, and the same as a
 * QR code (an SVG data URI for an <img>). Returned once; the secret is never sent again.
 */
#[TypeScript]
final class TwoFactorSetupData extends Data
{
    public function __construct(
        public string $secret,
        public string $qr_code,
    ) {}
}
