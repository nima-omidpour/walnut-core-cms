<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichTextMark;

/**
 * A section heading, levels 2 to 6 (the page title is the only h1). Reference block for
 * ADR 0007: rich text, an enum and a patterned string.
 *
 * attrs: { level: 2..6, text: rich text, anchor: "" or an id for links to this heading }
 */
final class HeadingBlock extends BlockType
{
    public const LEVELS = [2, 3, 4, 5, 6];

    /** Letters and digits in any script, then also `-` and `_`: a valid, readable HTML id. */
    public const ANCHOR_PATTERN = '[\p{L}\p{N}][\p{L}\p{N}_-]*';

    public function name(): string
    {
        return 'heading';
    }

    public function label(): string
    {
        return __('Heading');
    }

    protected function defineFields(): array
    {
        return [
            Field::enum('level', self::LEVELS)->label(__('Level')),
            Field::richText('text')
                ->max(300)
                ->marks([RichTextMark::Bold, RichTextMark::Italic, RichTextMark::Code, RichTextMark::Link])
                ->label(__('Text')),
            Field::string('anchor')->max(100)->pattern(self::ANCHOR_PATTERN)->label(__('Anchor')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->plainText('text')) === '';
    }
}
