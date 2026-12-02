<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockErrors;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\ChildBlocks;
use App\Core\Content\Blocks\Field;

/**
 * Side-by-side columns: holds one `column` block per part of its layout. The layout names the
 * column widths in percent (`33-67`: a third, then two thirds, from the start side).
 *
 * attrs: { layout, gap: small|large, stack_on_mobile }
 * children: column blocks, as many as the layout has parts
 */
final class ColumnsBlock extends BlockType
{
    public const LAYOUTS = ['50-50', '33-67', '67-33', '33-33-33', '25-25-25-25'];

    public function name(): string
    {
        return 'columns';
    }

    public function label(): string
    {
        return __('Columns');
    }

    public function category(): string
    {
        return 'layout';
    }

    protected function defineFields(): array
    {
        return [
            Field::enum('layout', self::LAYOUTS)->label(__('Layout')),
            Field::enum('gap', ['medium', 'small', 'large'])->label(__('Gap')),
            Field::boolean('stack_on_mobile')->default(true)->label(__('Stack on small screens')),
        ];
    }

    public function children(): ChildBlocks
    {
        return new ChildBlocks(allowed: ['column'], max: 4);
    }

    public static function columnCount(string $layout): int
    {
        return count(explode('-', $layout));
    }

    public function validate(array $attrs, array $children, string $path, BlockErrors $errors): void
    {
        $expected = self::columnCount((string) ($attrs['layout'] ?? '50-50'));

        if (count($children) !== $expected) {
            $errors->add($path.'.children', __('This layout needs :count columns.', ['count' => $expected]));
        }
    }
}
