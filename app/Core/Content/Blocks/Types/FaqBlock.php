<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichTextMark;

/**
 * Questions and answers; the renderer (task 1.7) also adds FAQPage structured data.
 *
 * attrs: { items: [{ question, answer: rich text }] }
 */
final class FaqBlock extends BlockType
{
    public const MAX_ITEMS = 50;

    public function name(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return __('Questions and answers');
    }

    public function category(): string
    {
        return 'widgets';
    }

    protected function defineFields(): array
    {
        return [
            Field::list('items', [
                Field::string('question')->max(300)->required()->label(__('Question')),
                Field::richText('answer')
                    ->max(5000)
                    ->marks([RichTextMark::Bold, RichTextMark::Italic, RichTextMark::Link])
                    ->label(__('Answer')),
            ])->max(self::MAX_ITEMS)->label(__('Questions')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return $block->items('items') === [];
    }
}
