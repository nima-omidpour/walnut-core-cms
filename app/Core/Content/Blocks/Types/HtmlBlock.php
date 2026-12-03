<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Support\ContentHtmlSanitizer;
use Illuminate\Support\HtmlString;

/**
 * Raw HTML. Full site control (docs/07): adding or changing one needs `content.html` (Admin by
 * default) and every change is logged with the before and after HTML. The HTML is sanitised with
 * the allow-list when it is saved and again before it is rendered.
 *
 * attrs: { html }
 */
final class HtmlBlock extends BlockType
{
    public const PERMISSION = 'content.html';

    public function __construct(private readonly ContentHtmlSanitizer $sanitizer) {}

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

    public function permission(): string
    {
        return self::PERMISSION;
    }

    public function prepare(array $attrs): array
    {
        $html = is_string($attrs['html'] ?? null) ? $attrs['html'] : '';

        return ['html' => $this->sanitizer->sanitize($html)];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->string('html')) === '';
    }

    public function viewData(BlockView $block): array
    {
        // Sanitised again on render: stored HTML may predate a stricter allow-list.
        return ['html' => new HtmlString($this->sanitizer->sanitize($block->string('html')))];
    }
}
