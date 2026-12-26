<?php

declare(strict_types=1);

namespace App\Core\PageCache\Listeners;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryEvent;
use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Events\EntryScheduled;
use App\Core\Content\Events\EntryTrashed;
use App\Core\Content\Events\EntryUnpublished;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TermDeleted;
use App\Core\Content\Events\TermUpdated;
use App\Core\Content\Models\Entry;
use App\Core\Navigation\Models\MenuItem;
use App\Core\PageCache\PageCache;

/**
 * Makes the cached pages that show a changed entry or term stale (task 1.19): the entry's own
 * page, every list of entries (home page, blog and archives, which covers its terms' archives),
 * and every page when a menu links to the entry and its address changed. Changes to drafts and
 * other entries the public cannot see are ignored, so autosaving a draft costs nothing.
 */
final class InvalidatePageCache
{
    public function __construct(private readonly PageCache $cache) {}

    public function entry(EntryEvent $event): void
    {
        $entry = $event->entry;
        $public = match (true) {
            $event instanceof EntryPublished, $event instanceof EntryUnpublished, $event instanceof EntryScheduled => true,
            $event instanceof EntryTrashed => $entry->status === EntryStatus::Published,
            default => $entry->isPublished(),
        };
        if (! $public) {
            return;
        }

        $tags = [PageCache::entry((int) $entry->id), PageCache::LISTS];
        // Its translations link to it (language switcher, hreflang), also when it is new to them.
        if ($entry->translation_key !== null) {
            foreach ($entry->translations()->whereKeyNot($entry->id)->pluck('id') as $id) {
                $tags[] = PageCache::entry((int) $id);
            }
        }
        $addressChanged = ! $event instanceof EntryUpdated || in_array('slug', $event->changed, true);
        if ($addressChanged && $this->inMenu($entry)) {
            $tags[] = PageCache::SITE;
        }

        $this->cache->invalidate(...$tags);
    }

    public function term(TermUpdated|TermDeleted $event): void
    {
        $this->cache->invalidate(PageCache::term((int) $event->term->id), PageCache::LISTS);
    }

    public function site(): void
    {
        $this->cache->flush();
    }

    private function inMenu(Entry $entry): bool
    {
        return MenuItem::query()
            ->where('linkable_type', $entry->getMorphClass())
            ->where('linkable_id', $entry->id)
            ->exists();
    }
}
