<?php

declare(strict_types=1);

namespace App\Core\Content\Jobs;

use App\Core\Content\Actions\IndexEntry;
use App\Core\Content\Models\Entry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Updates one entry's search text after a save (task 3.5). */
final class IndexEntryJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $entryId) {}

    public function handle(IndexEntry $index): void
    {
        $entry = Entry::query()->withTrashed()->find($this->entryId);

        if ($entry !== null) {
            $index->handle($entry);
        }
    }
}
