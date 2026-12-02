<?php

declare(strict_types=1);

namespace Tests\Support\Blocks;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\ChildBlocks;
use App\Core\Content\Blocks\Field;

/**
 * A test container block in a module namespace: holds up to three headings, buttons, callouts
 * or other rows, and renders with its own view (`blocks-test::row`) unless a theme overrides it.
 */
final class RowBlock extends BlockType
{
    public function name(): string
    {
        return 'test/row';
    }

    public function label(): string
    {
        return 'Row';
    }

    public function category(): string
    {
        return 'layout';
    }

    protected function defineFields(): array
    {
        return [
            Field::enum('gap', ['small', 'large']),
        ];
    }

    public function children(): ChildBlocks
    {
        return new ChildBlocks(allowed: ['heading', 'button', 'test/callout', 'test/row'], max: 3);
    }

    public function view(): string
    {
        return 'blocks-test::row';
    }
}
