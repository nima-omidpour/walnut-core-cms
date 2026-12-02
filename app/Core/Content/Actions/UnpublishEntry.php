<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryUnpublished;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;

/**
 * Takes a published entry off the site, or cancels a schedule, by turning it back into a
 * draft. A published entry keeps its publish date (republishing keeps it too); a scheduled
 * one forgets the planned time.
 */
final class UnpublishEntry
{
    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @throws InvalidEntryTransition when the entry is trashed or neither published nor scheduled
     */
    public function handle(Entry $entry): Entry
    {
        return $this->lock->change($entry, function (Entry $locked): Entry {
            if ($locked->trashed()) {
                throw InvalidEntryTransition::trashed();
            }
            // Pending too: an editor can send a submitted entry back to its author as a draft.
            if (! in_array($locked->status, [EntryStatus::Published, EntryStatus::Scheduled, EntryStatus::Pending], true)) {
                throw InvalidEntryTransition::notPublished();
            }

            if ($locked->status === EntryStatus::Scheduled) {
                $locked->published_at = null;
            }
            $locked->status = EntryStatus::Draft;
            $locked->save();

            EntryUnpublished::dispatch($locked);

            return $locked;
        });
    }
}
