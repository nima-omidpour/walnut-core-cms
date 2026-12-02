<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;

/**
 * A paragraph of formatted text.
 *
 * attrs: { text: rich text (every mark) }
 */
final class ParagraphBlock extends BlockType
{
    public function name(): string
    {
        return 'paragraph';
    }

    public function label(): string
    {
        return __('Paragraph');
    }

    protected function defineFields(): array
    {
        return [
            Field::richText('text')->max(10000)->label(__('Text')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->plainText('text')) === '';
    }
}
