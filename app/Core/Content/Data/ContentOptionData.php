<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A choice the editor offers: the stored value and its translated label. */
#[TypeScript]
final class ContentOptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}
