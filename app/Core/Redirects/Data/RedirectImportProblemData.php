<?php

declare(strict_types=1);

namespace App\Core\Redirects\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A CSV row that was skipped: its line in the file and why. */
#[TypeScript]
final class RedirectImportProblemData extends Data
{
    public function __construct(
        public int $line,
        public string $message,
    ) {}
}
