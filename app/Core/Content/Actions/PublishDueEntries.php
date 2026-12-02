<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryLock;

/**
 * Publishes every scheduled entry whose time has come. Run by the scheduler every minute
 * (PublishScheduledEntries). Safe to run twice or at the same time as an editor's change: each
 * entry is re-read under a row lock and only published if it is still scheduled and due, so
 * nothing is published twice and no event fires twice. Trashed entries are never published.
 */
final class PublishDueEntries
{
    /** Keeps one run short on shared hosting; the rest go in the next minute's run. */
    private const BATCH = 200;

    public function __construct(private readonly EntryLock $lock) {}

    /**
     * @return int how many entries were published
     */
    public function handle(): int
    {
        $due = Entry::query()
            ->where('status', EntryStatus::Scheduled->value)
            ->where('published_at', '<=', now())
            ->orderBy('published_at')
            ->limit(self::BATCH)
            ->pluck('id');

        $published = 0;
        foreach ($due as $id) {
            $published += $this->lock->change((int) $id, function (Entry $locked): int {
                if ($locked->trashed()
                    || $locked->status !== EntryStatus::Scheduled
                    || $locked->published_at === null
                    || $locked->published_at->isFuture()) {
                    return 0;
                }

                $locked->status = EntryStatus::Published;
                $locked->save();

                EntryPublished::dispatch($locked);

                return 1;
            });
        }

        return $published;
    }
}
