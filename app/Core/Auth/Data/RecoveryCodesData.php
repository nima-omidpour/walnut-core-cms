<?php

declare(strict_types=1);

namespace App\Core\Auth\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * New two-factor recovery codes, shown once when they are made.
 */
#[TypeScript]
final class RecoveryCodesData extends Data
{
    /**
     * @param  list<string>  $recovery_codes
     */
    public function __construct(
        public array $recovery_codes,
    ) {}
}
