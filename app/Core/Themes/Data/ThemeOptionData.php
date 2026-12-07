<?php

declare(strict_types=1);

namespace App\Core\Themes\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One choice of a select theme setting. */
#[TypeScript]
final class ThemeOptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}
