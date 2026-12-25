<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryRestored;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Brings an entry back from the trash with the status it had. One exception: a scheduled entry
 * whose time passed while it was in the trash comes back as a draft, so nothing goes live by
 * surprise the next minute; its editor can publish or reschedule it. And when the person who
 * restores it may not publish it, a published or scheduled entry comes back as a draft: an
 * Author cannot undo an editor's decision to take it off the site.
 */
final class RestoreEntry
{
    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @param  User|null  $actor  who restores it; null for trusted system code
     *
     * @throws InvalidEntryTransition when the entry is not in the trash
     */
    public function handle(Entry $entry, ?User $actor = null): Entry
    {
        return $this->lock->change($entry, function (Entry $locked) use ($actor): Entry {
            if (! $locked->trashed()) {
                throw InvalidEntryTransition::notTrashed();
            }

            if ($locked->status === EntryStatus::Scheduled
                && ($locked->published_at === null || ! $locked->published_at->isFuture())) {
                $locked->status = EntryStatus::Draft;
                $locked->published_at = null;
            }

            if ($actor !== null
                && in_array($locked->status, [EntryStatus::Published, EntryStatus::Scheduled], true)
                && ! Gate::forUser($actor)->allows('publish', $locked)) {
                if ($locked->status === EntryStatus::Scheduled) {
                    $locked->published_at = null;
                }
                $locked->status = EntryStatus::Draft;
            }

            $locked->restore();

            EntryRestored::dispatch($locked);

            return $locked;
        });
    }
}
