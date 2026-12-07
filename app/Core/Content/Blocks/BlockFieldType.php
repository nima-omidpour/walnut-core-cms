<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The value types a block field can have (ADR 0007). The admin builds its client-side checks
 * and the generic block form from these, so a block declared only in PHP is still editable.
 */
#[TypeScript]
enum BlockFieldType: string
{
    /** One line of plain text. */
    case String = 'string';

    /** Several lines of plain text. */
    case Text = 'text';

    /** Formatted text: Tiptap inline JSON (text nodes with marks, and hard breaks). */
    case RichText = 'rich_text';

    case Integer = 'integer';

    case Boolean = 'boolean';

    /** One of a fixed list of strings or integers. */
    case Enum = 'enum';

    /** A link target, checked against the URL scheme allow-list. */
    case Url = 'url';

    /** An image from the media library, stored as its id (never a file URL). */
    case Media = 'media';

    /** A list of objects, each with its own fields (such as FAQ items). */
    case List = 'list';
}
