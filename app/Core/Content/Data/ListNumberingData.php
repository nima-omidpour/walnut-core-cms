<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The row fields the editor fills when it adds many rows of a list at once (ADR 0022). */
#[TypeScript]
final class ListNumberingData extends Data
{
    public function __construct(
        /** The number field that counts up. */
        public string $group,
        /** The text field that gets each row's number. */
        public string $number,
    ) {}
}
