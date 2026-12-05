<?php

declare(strict_types=1);

namespace App\Core\Redirects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What a CSV import did. `problems` lists at most the first 100 skipped rows; `skipped` counts all. */
#[TypeScript]
final class RedirectImportResultData extends Data
{
    /**
     * @param  list<RedirectImportProblemData>  $problems
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $skipped,
        public array $problems,
    ) {}
}
