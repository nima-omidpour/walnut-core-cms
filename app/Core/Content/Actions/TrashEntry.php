<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Events\EntryTrashed;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;

/**
 * Moves an entry to the trash (soft delete). It leaves the public site at once but keeps its
 * status, slug and terms, so restoring brings it back as it was. A scheduled entry in the
 * trash is never published.
 */
final class TrashEntry
{
    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @throws InvalidEntryTransition when the entry is already in the trash
     */
    public function handle(Entry $entry): Entry
    {
        return $this->lock->change($entry, function (Entry $locked): Entry {
            if ($locked->trashed()) {
                throw InvalidEntryTransition::trashed();
            }

            $locked->delete();

            EntryTrashed::dispatch($locked);

            return $locked;
        });
    }
}
