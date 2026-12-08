<?php

declare(strict_types=1);

namespace App\Core\Forms\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The kinds of field a public form can have. */
#[TypeScript]
enum FormFieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Email = 'email';
    case Tel = 'tel';
    case Number = 'number';
    case Select = 'select';
    case Radio = 'radio';
    /** One box to tick, such as consent. */
    case Checkbox = 'checkbox';
    /** A private attachment. */
    case File = 'file';

    public function hasOptions(): bool
    {
        return $this === self::Select || $this === self::Radio;
    }
}
