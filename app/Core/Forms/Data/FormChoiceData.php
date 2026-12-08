<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A form in the block editor's picker. */
#[TypeScript]
final class FormChoiceData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
