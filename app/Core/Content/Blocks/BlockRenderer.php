<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use App\Core\Content\Blocks\Media\MediaResolver;
use Illuminate\Support\HtmlString;
use Illuminate\View\Factory as ViewFactory;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

/**
 * Turns stored blocks into HTML with Blade views (ADR 0007).
 *
 * For each block the first view that exists is used:
 * 1. `theme::blocks.<name>`: the active child theme, its parent theme, then the core views in
 *    resources/views/theme/blocks (the theme loader's resolution order, ADR 0005);
 * 2. the block type's own {@see BlockType::view()} (a module's default view).
 *
 * The stored JSON is not trusted: blocks are upgraded, and a block of an unknown type, with
 * attributes that fail its fields, or without a view is left out (and logged), so one bad
 * block never breaks a page. At most {@see MAX_RENDERED} blocks are rendered for one document,
 * those of its reusable blocks included.
 */
final class BlockRenderer
{
    /** Twice what a document may hold: a reusable block can grow after it was put on a page. */
    public const MAX_RENDERED = 2 * BlockValidator::MAX_BLOCKS;

    /** How many render() calls are running (a reusable block renders inside its page). */
    private static int $running = 0;

    /** Blocks rendered for the outermost of them. */
    private static int $rendered = 0;

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly BlockMigrator $migrator,
        private readonly BlockValidator $validator,
        private readonly ViewFactory $views,
        private readonly LoggerInterface $log,
    ) {}

    /**
     * @param  array<mixed>  $blocks  stored content (entries.content)
     */
    public function render(array $blocks): HtmlString
    {
        if (self::$running === 0) {
            self::$rendered = 0;
        }

        self::$running++;
        try {
            return new HtmlString($this->renderList($this->migrator->upgrade($blocks), 1, null));
        } finally {
            self::$running--;
        }
    }

    /**
     * @param  array<mixed>  $blocks
     */
    private function renderList(array $blocks, int $depth, ?BlockType $parent): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block, $depth, $parent);
        }

        return $html;
    }

    private function renderBlock(mixed $block, int $depth, ?BlockType $parent): string
    {
        if (! is_array($block) || ! is_string($block['type'] ?? null)) {
            return '';
        }

        if (++self::$rendered > self::MAX_RENDERED) {
            if (self::$rendered === self::MAX_RENDERED + 1) {
                $this->log->warning('A page has too many blocks; the rest is left out.', ['max' => self::MAX_RENDERED]);
            }

            return '';
        }

        $type = $this->registry->find($block['type']);
        if ($type === null || ! BlockValidator::fits($type, $parent) || ($block['v'] ?? null) !== $type->version()) {
            // An unavailable module's block, or one newer than this site: nothing to show.
            return '';
        }

        $errors = new BlockErrors;
        $attrs = $this->validator->attributes($type, $block['attrs'] ?? [], 'attrs', $errors);
        if (! $errors->isEmpty()) {
            $this->log->warning('A block was not rendered because its stored attributes are not valid.', [
                'type' => $type->name(),
                'id' => $block['id'] ?? null,
                'errors' => $errors->all(),
            ]);

            return '';
        }

        $children = '';
        $childRule = $type->children();
        if ($childRule !== null && $depth < BlockValidator::MAX_DEPTH && is_array($block['children'] ?? null)) {
            $children = $this->renderList($block['children'], $depth + 1, $type);
        }

        $view = new BlockView(
            id: is_string($block['id'] ?? null) ? $block['id'] : '',
            type: $type->name(),
            attrs: $attrs,
            children: new HtmlString($children),
        );

        if ($type->isEmpty($view)) {
            return '';
        }

        // A block's images in one query (RenderEntryContent has usually loaded them already).
        $mediaIds = Field::mediaIds($type->fields(), $attrs);
        if ($mediaIds !== []) {
            app(MediaResolver::class)->images($mediaIds);
        }

        $path = $this->viewPath($type);
        if ($path === null) {
            $this->log->error('A block has no view to render it.', ['type' => $type->name()]);

            return '';
        }

        // A view may decide there is nothing to show (an image no longer in the library).
        $html = trim($this->views->file($path, ['block' => $view, ...$type->viewData($view)])->render());

        return $html === '' ? '' : $html."\n";
    }

    /** The view file: a theme's override first, then the block type's own view. */
    private function viewPath(BlockType $type): ?string
    {
        $candidates = array_unique(['theme::blocks.'.str_replace('/', '.', $type->name()), $type->view()]);

        foreach ($candidates as $name) {
            try {
                return $this->views->getFinder()->find($name);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        return null;
    }
}
