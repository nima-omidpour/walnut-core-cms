<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockRenderer;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Models\Entry;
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

    public function __construct(
        private readonly BlockRenderer $renderer,
        private readonly Cache $cache,
        private readonly ThemeManager $themes,
        private readonly BlockRegistry $registry,
    ) {}

    public function handle(Entry $entry): HtmlString
    {
        $key = self::key((int) $entry->id);
        $fingerprint = $this->fingerprint($entry);

        $cached = $this->cache->get($key);
        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint && is_string($cached['html'] ?? null)) {
            return new HtmlString($cached['html']);
        }

        $html = $this->renderer->render($entry->content ?? [])->toHtml();
        $this->cache->put($key, ['fingerprint' => $fingerprint, 'html' => $html], (int) config('walnut.render_cache_ttl', 86400));

        return new HtmlString($html);
    }

    public function forget(int $entryId): void
    {
        $this->cache->forget(self::key($entryId));
    }

    public static function key(int $entryId): string
    {
        return self::KEY_PREFIX.$entryId;
    }

    private function fingerprint(Entry $entry): string
    {
        return sha1(implode('|', [
            $entry->updated_at?->getTimestamp() ?? 0,
            app()->getLocale(),
            implode(',', array_map(fn (ThemeManifest $theme): string => $theme->slug.'@'.$theme->version, $this->themes->chain())),
            implode(',', array_map(fn (BlockType $type): string => $type->name().'@'.$type->version(), $this->registry->all())),
            implode(',', (array) config('walnut.video_providers', [])),
        ]));
    }
}
