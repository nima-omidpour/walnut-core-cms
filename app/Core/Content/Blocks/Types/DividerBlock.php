<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\Field;

/**
 * A break between sections: a line, a short line, dots, or empty space.
 *
 * attrs: { style: line|short|dots|space }
 */
final class DividerBlock extends BlockType
{
    public const STYLES = ['line', 'short', 'dots', 'space'];

    public function name(): string
    {
        return 'divider';
    }

    public function label(): string
    {
        return __('Divider');
    }

    public function category(): string
    {
        return 'design';
    }

    protected function defineFields(): array
    {
        return [
            Field::enum('style', self::STYLES)->label(__('Style')),
        ];
    }
}
