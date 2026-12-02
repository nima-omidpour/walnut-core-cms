<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Runs a change on an entry inside a transaction, on a fresh copy of the row read with
 * `lockForUpdate()`. Two requests (or the scheduler and an editor) changing the same entry
 * therefore take turns, and each decides from the current state, not a stale one.
 */
final class EntryLock
{
    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @template TResult
     *
     * @param  Entry|int  $entry  the entry or its id
     * @param  Closure(Entry): TResult  $change
     * @return TResult
     */
    public function change(Entry|int $entry, Closure $change): mixed
    {
        $id = $entry instanceof Entry ? $entry->getKey() : $entry;

        return $this->database->transaction(function () use ($id, $change): mixed {
            $locked = Entry::withTrashed()->lockForUpdate()->findOrFail($id);

            return $change($locked);
        });
    }
}
