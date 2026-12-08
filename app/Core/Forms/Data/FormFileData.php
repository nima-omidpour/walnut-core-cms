<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** An attachment. Where it is stored is never told; it is downloaded by its position. */
#[TypeScript]
final class FormFileData extends Data
{
    public function __construct(
        public string $label,
        public string $name,
        public int $size,
    ) {}
}
