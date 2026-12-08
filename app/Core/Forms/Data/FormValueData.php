<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One answer, with the label the field had when it was sent. */
#[TypeScript]
final class FormValueData extends Data
{
    public function __construct(
        public string $name,
        public string $label,
        public string $type,
        public string $value,
    ) {}
}
