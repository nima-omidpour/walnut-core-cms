<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;

/**
 * A link styled as a button. Reference block for ADR 0007: plain text, a URL checked against
 * the scheme allow-list, enums and a boolean.
 *
 * attrs: { label, url, style: primary|secondary|outline, align: start|center|end, new_tab }
 */
final class ButtonBlock extends BlockType
{
    public const STYLES = ['primary', 'secondary', 'outline'];

    /** Logical alignment: `start` is the right side in Persian and the left side in English. */
    public const ALIGNMENTS = ['start', 'center', 'end'];

    public function name(): string
    {
        return 'button';
    }

    public function label(): string
    {
        return __('Button');
    }

    public function category(): string
    {
        return 'design';
    }

    protected function defineFields(): array
    {
        return [
            Field::string('label')->max(100)->label(__('Button text')),
            Field::url('url')->label(__('Link')),
            Field::enum('style', self::STYLES)->label(__('Style')),
            Field::enum('align', self::ALIGNMENTS)->label(__('Alignment')),
            Field::boolean('new_tab')->label(__('Open in a new tab')),
        ];
    }

    /** A button needs both text and a link. */
    public function isEmpty(BlockView $block): bool
    {
        return trim($block->string('label')) === '' || $block->string('url') === '';
    }
}
