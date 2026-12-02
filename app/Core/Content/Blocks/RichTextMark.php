<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The inline formatting rich text may carry. The names are Tiptap's mark names, so the editor's
 * JSON is stored as it is. Only `link` has attributes (`href`, `target`).
 */
#[TypeScript]
enum RichTextMark: string
{
    case Bold = 'bold';
    case Italic = 'italic';
    case Underline = 'underline';
    case Strike = 'strike';
    case Code = 'code';
    case Link = 'link';

    /** The HTML element the mark renders as (a link is built separately). */
    public function tag(): string
    {
        return match ($this) {
            self::Bold => 'strong',
            self::Italic => 'em',
            self::Underline => 'u',
            self::Strike => 's',
            self::Code => 'code',
            self::Link => 'a',
        };
    }
}
