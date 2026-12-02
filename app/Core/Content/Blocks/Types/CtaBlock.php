<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichTextMark;

/**
 * A call to action: a title, a short text and a button, in a highlighted box.
 *
 * attrs: { title, text: rich text, button_label, button_url, new_tab, tone: accent|subtle }
 */
final class CtaBlock extends BlockType
{
    public const TONES = ['accent', 'subtle'];

    public function name(): string
    {
        return 'cta';
    }

    public function label(): string
    {
        return __('Call to action');
    }

    public function category(): string
    {
        return 'design';
    }

    protected function defineFields(): array
    {
        return [
            Field::string('title')->max(150)->label(__('Title')),
            Field::richText('text')
                ->max(1000)
                ->marks([RichTextMark::Bold, RichTextMark::Italic, RichTextMark::Link])
                ->label(__('Text')),
            Field::string('button_label')->max(100)->label(__('Button text')),
            Field::url('button_url')->label(__('Button link')),
            Field::boolean('new_tab')->label(__('Open in a new tab')),
            Field::enum('tone', self::TONES)->label(__('Style')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->string('title')) === '' && trim($block->plainText('text')) === '';
    }
}
