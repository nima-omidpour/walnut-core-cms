<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One choice of a select or radio field: what is sent, and what people read. */
#[TypeScript]
final class FormOptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}
