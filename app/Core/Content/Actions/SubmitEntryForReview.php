<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntrySubmittedForReview;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;

/**
 * An author who may not publish hands a draft to the editors: draft → pending. An editor then
 * publishes or schedules it (or unpublishes it back to draft).
 */
final class SubmitEntryForReview
{
    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @throws InvalidEntryTransition when the entry is trashed or not a draft
     */
    public function handle(Entry $entry): Entry
    {
        return $this->lock->change($entry, function (Entry $locked): Entry {
            if ($locked->trashed()) {
                throw InvalidEntryTransition::trashed();
            }
            if ($locked->status !== EntryStatus::Draft) {
                throw InvalidEntryTransition::notDraft();
            }

            $locked->status = EntryStatus::Pending;
            $locked->save();

            EntrySubmittedForReview::dispatch($locked);

            return $locked;
        });
    }
}
