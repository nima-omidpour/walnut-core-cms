<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;

/**
 * Raw HTML. Full site control (docs/07): task 1.7 restricts it to the `content.html`
 * permission, logs every change and sanitises it on render.
 *
 * attrs: { html }
 */
final class HtmlBlock extends BlockType
{
    public function name(): string
    {
        return 'html';
    }

    public function label(): string
    {
        return __('HTML');
    }

    public function category(): string
    {
        return 'widgets';
    }

    protected function defineFields(): array
    {
        return [
            Field::text('html')->max(50000)->label(__('HTML code')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->string('html')) === '';
    }
}
