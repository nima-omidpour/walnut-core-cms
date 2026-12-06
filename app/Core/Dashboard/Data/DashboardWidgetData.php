<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One card: its key (which React component draws it), column, and its own data. */
#[TypeScript]
final class DashboardWidgetData extends Data
{
    /**
     * @param  'main'|'side'  $column
     * @param  array<string, mixed>  $data  the card's own Data class, as an array
     */
    public function __construct(
        public string $key,
        public string $column,
        public array $data,
    ) {}
}
