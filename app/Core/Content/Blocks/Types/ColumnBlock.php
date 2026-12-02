<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\ChildBlocks;

/**
 * One column of a columns block. It exists only inside columns, and holds any block except
 * columns (no columns inside columns).
 */
final class ColumnBlock extends BlockType
{
    public function name(): string
    {
        return 'column';
    }

    public function label(): string
    {
        return __('Column');
    }

    public function category(): string
    {
        return 'layout';
    }

    protected function defineFields(): array
    {
        return [];
    }

    public function children(): ChildBlocks
    {
        return new ChildBlocks(max: 50, except: ['columns', 'column']);
    }

    public function parents(): array
    {
        return ['columns'];
    }
}
