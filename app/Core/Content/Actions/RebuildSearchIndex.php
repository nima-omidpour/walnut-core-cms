<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Entry;

/**
 * Indexes entries again, a chunk at a time (task 3.5), so a large site never needs one long
 * request or job on shared hosting.
 */
final class RebuildSearchIndex
{
    private const CHUNK = 100;

    public function __construct(private readonly IndexEntry $index) {}

    /**
     * Indexes the next chunk after the given id.
     *
     * @param  bool  $reusableOnly  only entries that use a reusable block
     * @return int|null the last id indexed, or null when there is nothing left
     */
    public function handle(int $afterId = 0, bool $reusableOnly = false): ?int
    {
        $query = Entry::query()->withTrashed()->where('id', '>', $afterId)->orderBy('id')->limit(self::CHUNK);

        if ($reusableOnly) {
            $query->where('content', 'like', '%"reusable"%');
        }

        $entries = $query->get();
        foreach ($entries as $entry) {
            $this->index->handle($entry);
        }

        $last = $entries->last();

        return $last === null || $entries->count() < self::CHUNK ? null : (int) $last->id;
    }
}
