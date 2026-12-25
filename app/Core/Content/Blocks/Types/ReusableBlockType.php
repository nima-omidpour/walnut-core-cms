<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockErrors;
use App\Core\Content\Blocks\BlockRenderer;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Support\ReusableBlocks;
use Illuminate\Support\HtmlString;

/**
 * A reference to a reusable block of the content library (task 3.3, ADR 0013): the entry stores
 * only the id, and the page shows the library item's blocks as they are now, so editing the
 * item changes every page that uses it.
 *
 * attrs: { ref: id of the reusable block }
 */
final class ReusableBlockType extends BlockType
{
    /** How deep reusable blocks are being rendered; a reusable block never holds another one. */
    private static int $depth = 0;

    public function __construct(private readonly ReusableBlocks $library) {}

    public function name(): string
    {
        return 'reusable';
    }

    public function label(): string
    {
        return __('Reusable block');
    }

    public function category(): string
    {
        return 'widgets';
    }

    protected function defineFields(): array
    {
        return [
            Field::integer('ref')->required()->min(1)->label(__('Reusable block')),
        ];
    }

    public function validate(array $attrs, array $children, string $path, BlockErrors $errors): void
    {
        $ref = $attrs['ref'] ?? null;

        if (is_int($ref) && ! $this->library->exists($ref)) {
            $errors->add($path.'.attrs.ref', __('This reusable block no longer exists.'));
        }
    }

    /** The blocks it shows count on every page that uses it. */
    public function weight(array $attrs): int
    {
        $ref = $attrs['ref'] ?? null;

        return is_int($ref) ? 1 + $this->library->size($ref) : 1;
    }

    public function viewData(BlockView $block): array
    {
        $content = $this->library->content($block->integer('ref'));

        // One level only: a reusable block cannot hold another (the library refuses it), and
        // this stops a loop in data that was changed by hand.
        if ($content === null || self::$depth > 0) {
            return ['html' => new HtmlString('')];
        }

        self::$depth++;
        try {
            return ['html' => app(BlockRenderer::class)->render($content)];
        } finally {
            self::$depth--;
        }
    }
}
