<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryScheduled;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Sets an entry to go live at a future time; the scheduler publishes it when that time comes
 * (PublishDueEntries). A scheduled entry can be rescheduled. A published one must be
 * unpublished first, so a live page never disappears by accident.
 */
final class ScheduleEntry
{
    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @throws InvalidEntryTransition when the entry is trashed or published, or the time has passed
     */
    public function handle(Entry $entry, CarbonInterface $at): Entry
    {
        return $this->lock->change($entry, function (Entry $locked) use ($at): Entry {
            if ($locked->trashed()) {
                throw InvalidEntryTransition::trashed();
            }
            if ($locked->status === EntryStatus::Published) {
                throw InvalidEntryTransition::publishedCannotBeScheduled();
            }
            if (! $at->isFuture()) {
                throw InvalidEntryTransition::scheduleInThePast();
            }

            $locked->status = EntryStatus::Scheduled;
            // Stored in UTC like every timestamp (docs/03), whatever zone the caller used.
            $locked->published_at = Carbon::instance($at)->utc();
            $locked->save();

            EntryScheduled::dispatch($locked);

            return $locked;
        });
    }
}
