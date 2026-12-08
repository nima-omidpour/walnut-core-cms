<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A field that applies only while another field has this value, such as the land size when the
 * sender says they own land. Otherwise it is neither required nor kept.
 */
#[TypeScript]
final class FormConditionData extends Data
{
    public function __construct(
        public string $field,
        public string $value,
    ) {}
}
