<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichTextMark;

/**
 * A quotation and who said it.
 *
 * attrs: { text: rich text, citation }
 */
final class QuoteBlock extends BlockType
{
    public function name(): string
    {
        return 'quote';
    }

    public function label(): string
    {
        return __('Quote');
    }

    protected function defineFields(): array
    {
        return [
            Field::richText('text')
                ->max(2000)
                ->marks([RichTextMark::Bold, RichTextMark::Italic, RichTextMark::Link])
                ->label(__('Quote')),
            Field::string('citation')->max(200)->label(__('Source')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->plainText('text')) === '';
    }
}
