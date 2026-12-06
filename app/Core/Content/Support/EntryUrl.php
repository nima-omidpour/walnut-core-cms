<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\SettingsManager;

/**
 * The public address of an entry (task 1.15): pages at `/{slug}` (flat, whatever their parent),
 * posts at `/blog/{slug}`, and the page chosen as the front page at `/`. The editor shows the
 * same (resources/admin/src/features/entries/EditorSidebar.tsx). This is the one place that
 * builds entry paths; the public routes are in routes/web.php.
 */
final class EntryUrl
{
    /** Where posts live, and where the list of all posts is. */
    public const BLOG_PREFIX = 'blog';

    /**
     * First path segments the site uses for itself, so no page may take them as its slug: the
     * public archives, the admin and its API, previews, files served from public/, and the
     * framework's own routes. GenerateEntrySlug moves a page off them (`blog` becomes `blog-2`).
     */
    public const RESERVED_PAGE_SLUGS = [
        'admin', 'api', 'archive', 'author', 'blog', 'build', 'category', 'docs', 'favicon',
        'feed', 'install', 'login', 'logout', 'media', 'page', 'preview', 'robots', 'sanctum', 'search',
        'sitemap', 'storage', 'tag', 'themes', 'up', 'vendor',
    ];

    public static function path(Entry $entry): string
    {
        if ($entry->type === EntryType::Post) {
            return '/'.self::BLOG_PREFIX.'/'.rawurlencode($entry->slug);
        }

        if (self::isFrontPage($entry)) {
            return '/';
        }

        return '/'.rawurlencode($entry->slug);
    }

    public static function url(Entry $entry): string
    {
        return url(self::path($entry));
    }

    public static function isReservedPageSlug(string $slug): bool
    {
        return in_array($slug, self::RESERVED_PAGE_SLUGS, true);
    }

    /** Whether this page is the one the reading settings show at `/`. */
    public static function isFrontPage(Entry $entry): bool
    {
        $frontPageId = app(SettingsManager::class)->get(ReadingSettings::name(), 'front_page_id');

        return is_int($frontPageId) && $frontPageId === (int) $entry->id;
    }
}
