<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Continue writing": the user's latest drafts. */
#[TypeScript]
final class DraftsCardData extends Data
{
    /**
     * @param  list<DashboardEntryData>  $entries
     */
    public function __construct(
        public array $entries,
        /** All of the user's drafts, shown or not. */
        public int $total,
    ) {}
}
