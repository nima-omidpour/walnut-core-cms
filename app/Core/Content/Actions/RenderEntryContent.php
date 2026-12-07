<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockRenderer;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\ReusableBlocks;
use App\Core\Themes\ThemeManager;
use App\Core\Themes\ThemeManifest;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\HtmlString;

/**
 * An entry's content as HTML, from the rendered-HTML cache when possible (docs/02 decision 4).
 *
 * One cache item per entry holds the HTML and a fingerprint of everything it was made from: the
 * entry's last save, the language, the active theme chain (slugs and versions), the block type
 * versions and the allowed video providers. A different fingerprint renders again, so a theme
 * switch or a block upgrade never serves stale HTML. Saving, trashing or restoring the entry
 * clears its item ({@see forget()}, called by the content service provider's listeners).
 * Media changes (task 1.11) must clear it too; the item also expires after
 * `walnut.render_cache_ttl` seconds.
 */
final class RenderEntryContent
{
    public const KEY_PREFIX = 'walnut:entry-html:';

    /** Part of every fingerprint: changing it renders every entry again ("Clear cache"). */
    private const GENERATION_KEY = 'walnut:entry-html-generation';

    public function __construct(
        private readonly BlockRenderer $renderer,
        private readonly Cache $cache,
        private readonly ThemeManager $themes,
        private readonly BlockRegistry $registry,
        private readonly MediaResolver $media,
        private readonly ReusableBlocks $library,
    ) {}

    public function handle(Entry $entry): HtmlString
    {
        $key = self::key((int) $entry->id);
        $fingerprint = $this->fingerprint($entry);

        $cached = $this->cache->get($key);
        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint && is_string($cached['html'] ?? null)) {
            return new HtmlString($cached['html']);
        }

        $content = $entry->content ?? [];

        // Every image of every block in one query; the blocks then find theirs in the
        // resolver's memory instead of each asking the database (task 2.4).
        $this->media->images(array_values(array_unique([...self::mediaIds($content), ...$this->mediaFieldIds($content)])));

        $html = $this->renderer->render($content)->toHtml();
        $this->cache->put($key, ['fingerprint' => $fingerprint, 'html' => $html], (int) config('walnut.render_cache_ttl', 86400));

        return new HtmlString($html);
    }

    public function forget(int $entryId): void
    {
        $this->cache->forget(self::key($entryId));
    }

    public function forgetAll(): void
    {
        $this->cache->forever(self::GENERATION_KEY, bin2hex(random_bytes(8)));
    }

    public static function key(int $entryId): string
    {
        return self::KEY_PREFIX.$entryId;
    }

    /**
     * Every `media_id` in the blocks' attributes, at any depth (an image block's own id, the
     * items of a gallery, blocks nested in columns). The image and gallery blocks use this
     * name; fields declared with Field::media() are found by {@see mediaFieldIds()}.
     *
     * @return list<int>
     */
    public static function mediaIds(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $key => $item) {
            if ($key === 'media_id' && is_int($item) && $item > 0) {
                $ids[] = $item;
            } elseif (is_array($item)) {
                array_push($ids, ...self::mediaIds($item));
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * The ids in every block's media fields, at any depth.
     *
     * @return list<int>
     */
    private function mediaFieldIds(mixed $blocks): array
    {
        if (! is_array($blocks)) {
            return [];
        }

        $ids = [];
        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = is_string($block['type'] ?? null) ? $this->registry->find($block['type']) : null;
            if ($type !== null && is_array($block['attrs'] ?? null)) {
                array_push($ids, ...Field::mediaIds($type->fields(), $block['attrs']));
            }

            array_push($ids, ...$this->mediaFieldIds($block['children'] ?? null));
        }

        return $ids;
    }

    private function fingerprint(Entry $entry): string
    {
        return sha1(implode('|', [
            $entry->updated_at?->getTimestamp() ?? 0,
            app()->getLocale(),
            implode(',', array_map(fn (ThemeManifest $theme): string => $theme->slug.'@'.$theme->version, $this->themes->chain())),
            // A theme's block views may read its settings (task 3.8).
            (string) json_encode($this->themes->settingValues()),
            implode(',', array_map(fn (BlockType $type): string => $type->name().'@'.$type->version(), $this->registry->all())),
            implode(',', (array) config('walnut.video_providers', [])),
            // Any change to a reusable block renders the entries that use it again (task 3.3).
            $this->library->version(),
            (string) $this->cache->get(self::GENERATION_KEY, ''),
        ]));
    }
}
