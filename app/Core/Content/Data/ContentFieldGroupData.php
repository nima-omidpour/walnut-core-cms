<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Fields the editor shows together in the middle of the screen (ADR 0023). */
#[TypeScript]
final class ContentFieldGroupData extends Data
{
    /**
     * @param  list<string>  $fields  names of fields of the type
     */
    public function __construct(
        public string $label,
        public array $fields,
    ) {}
}
