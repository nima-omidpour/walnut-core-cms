<?php

declare(strict_types=1);

namespace App\Core\Media\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What the signed-in user may do with one file, so the admin shows only actions that work. */
#[TypeScript]
final class MediaAbilitiesData extends Data
{
    public function __construct(
        public bool $update,
        public bool $delete,
    ) {}
}
