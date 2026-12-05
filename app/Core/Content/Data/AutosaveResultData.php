<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Enums\AutosaveTarget;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The answer to an autosave. `entry` is the entry as now stored: after a draft autosave it has
 * the new `updated_at` to send with the next save; after a copy autosave it is unchanged.
 */
#[TypeScript]
final class AutosaveResultData extends Data
{
    public function __construct(
        public AutosaveTarget $target,
        public string $saved_at,
        public EntryData $entry,
    ) {}
}
