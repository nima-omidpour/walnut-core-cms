<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntrySearchText;
use App\Core\Content\Support\SearchNormalizer;
use App\Core\PageCache\PageCache;

/**
 * Writes an entry's normalised search text (task 3.5). The write does not touch `updated_at`
 * (editors' conflict checks) or fire model events. When the text of a published entry changes,
 * cached public lists (search results among them) become stale.
 */
final class IndexEntry
{
    /** Far more than a long article; keeps one entry from bloating the index. */
    private const MAX_LENGTH = 200_000;

    public function __construct(
        private readonly EntrySearchText $text,
        private readonly SearchNormalizer $normalizer,
        private readonly PageCache $pages,
    ) {}

    public function handle(Entry $entry): void
    {
        $text = mb_substr($this->normalizer->forIndex($this->text->for($entry)), 0, self::MAX_LENGTH, 'UTF-8');

        if ($text === $entry->search_text) {
            return;
        }

        Entry::query()->withTrashed()->whereKey($entry->getKey())->toBase()->update(['search_text' => $text]);

        if ($entry->isPublished()) {
            $this->pages->invalidate(PageCache::LISTS);
        }
    }
}
