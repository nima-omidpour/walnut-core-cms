<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;

/**
 * Publishes an entry now: a draft, an entry waiting for review, or a scheduled one (early).
 * An entry that was published before and then unpublished keeps its original publish date;
 * otherwise the publish date is now.
 */
final class PublishEntry
{
    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @throws InvalidEntryTransition when the entry is trashed or already published
     */
    public function handle(Entry $entry): Entry
    {
        return $this->lock->change($entry, function (Entry $locked): Entry {
            if ($locked->trashed()) {
                throw InvalidEntryTransition::trashed();
            }
            if ($locked->status === EntryStatus::Published) {
                throw InvalidEntryTransition::alreadyPublished();
            }

            if ($locked->published_at === null || $locked->published_at->isFuture()) {
                $locked->published_at = now();
            }
            $locked->status = EntryStatus::Published;
            $locked->save();

            EntryPublished::dispatch($locked);

            return $locked;
        });
    }
}
