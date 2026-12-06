<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Site health": a few checks with an ok or warning state. */
#[TypeScript]
final class HealthCardData extends Data
{
    /**
     * @param  list<HealthCheckData>  $checks
     */
    public function __construct(public array $checks) {}
}
