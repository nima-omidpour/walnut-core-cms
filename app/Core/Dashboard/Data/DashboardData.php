<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The dashboard: how many things wait for the user, and the cards they may see. */
#[TypeScript]
final class DashboardData extends Data
{
    /**
     * @param  list<DashboardWidgetData>  $widgets  main column first, each column in order
     */
    public function __construct(
        public int $waiting,
        public array $widgets,
    ) {}
}
