<?php

declare(strict_types=1);

namespace App\Core\Content\Jobs;

use App\Core\Content\Actions\RebuildSearchIndex;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Indexes entries again, one chunk per job (task 3.5). */
final class RebuildSearchIndexJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $afterId = 0,
        public readonly bool $reusableOnly = false,
    ) {}

    public function handle(RebuildSearchIndex $rebuild): void
    {
        $last = $rebuild->handle($this->afterId, $this->reusableOnly);

        if ($last !== null) {
            self::dispatch($last, $this->reusableOnly);
        }
    }
}
