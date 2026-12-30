<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The kinds of custom field a content type can declare (task 3.2). Each is validated and
 * normalised by PrepareEntryFields and drawn by the editor's "Details" section.
 *
 * Stored values: text, textarea, url and select are strings; number is an int (or a float when
 * the field allows decimals); boolean is a bool; date is `Y-m-d` (a Gregorian calendar day, shown
 * as a Jalali date in Persian); media is a media id; list is a list of rows, each an object with
 * an `id` that never changes and the values of the list's own fields; reference is the `id` of a
 * row in one of the entry's lists.
 */
#[TypeScript]
enum ContentFieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Boolean = 'boolean';
    case Select = 'select';
    case Url = 'url';
    case Date = 'date';
    case Media = 'media';

    /** Rows with fields of their own (ADR 0022). */
    case List = 'list';

    /** One row of another list of the same entry. */
    case Reference = 'reference';
}
