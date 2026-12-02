<?php

declare(strict_types=1);

namespace App\Core\Content\Jobs;

use App\Core\Content\Actions\PublishDueEntries;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Publishes scheduled entries whose time has come. The scheduler runs it every minute
 * (routes/console.php), straight away rather than through the queue: on shared hosting the
 * queue worker only runs from cron too, and a scheduled post should not wait for it. Slow
 * follow-up work (cache purge, sitemaps) belongs in queued listeners of EntryPublished.
 */
final class PublishScheduledEntries
{
    use Dispatchable;

    public function handle(PublishDueEntries $publishDueEntries): void
    {
        $publishDueEntries->handle();
    }
}
