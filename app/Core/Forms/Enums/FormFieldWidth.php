<?php

declare(strict_types=1);

namespace App\Core\Forms\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** How much of the row a field takes on wide screens. Narrow screens show one per row. */
#[TypeScript]
enum FormFieldWidth: string
{
    case Full = 'full';
    case Half = 'half';
    case Third = 'third';
}
