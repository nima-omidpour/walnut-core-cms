<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\SettingsManager;

/**
 * The public address of an entry (tasks 1.15 and 3.2): pages at `/{slug}` (flat, whatever their
 * parent), posts at `/blog/{slug}`, entries of a custom content type at `/{prefix}/{slug}`, and
 * the page chosen as the front page at `/`. The editor shows the same
 * (resources/admin/src/features/entries/public-path.ts). This is the one place that builds entry
 * paths; the public routes are in routes/web.php.
 */
final class EntryUrl
{
    /** Where posts live, and where the list of all posts is. */
    public const BLOG_PREFIX = 'blog';

    /**
     * First path segments the site uses for itself, so no page may take them as its slug and no
     * custom content type as its prefix: the public archives, the admin and its API, previews,
     * files served from public/, and the framework's own routes. GenerateEntrySlug moves a page
     * off them (`blog` becomes `blog-2`), and so off the custom types' prefixes.
     */
    public const RESERVED_PAGE_SLUGS = [
        'admin', 'api', 'archive', 'author', 'blog', 'build', 'category', 'docs', 'favicon',
        'feed', 'install', 'login', 'logout', 'media', 'page', 'preview', 'robots', 'sanctum', 'search',
        'sitemap', 'storage', 'tag', 'themes', 'up', 'vendor',
    ];

    public static function path(Entry $entry): string
    {
        $type = $entry->contentType();

        if ($type->is(ContentType::PAGE) && self::isFrontPage($entry)) {
            return '/';
        }

        return $type->path($entry->slug);
    }

    public static function url(Entry $entry): string
    {
        return url(self::path($entry));
    }

    public static function isReservedPageSlug(string $slug): bool
    {
        return in_array($slug, self::RESERVED_PAGE_SLUGS, true);
    }

    /**
     * Slugs a page may not take: the reserved words and the custom content types' prefixes.
     *
     * @return list<string>
     */
    public static function takenPageSlugs(): array
    {
        return [...self::RESERVED_PAGE_SLUGS, ...app(ContentTypeRegistry::class)->customPrefixes()];
    }

    /** Whether this page is the one the reading settings show at `/`. */
    public static function isFrontPage(Entry $entry): bool
    {
        $frontPageId = app(SettingsManager::class)->get(ReadingSettings::name(), 'front_page_id');

        return is_int($frontPageId) && $frontPageId === (int) $entry->id;
    }
}
