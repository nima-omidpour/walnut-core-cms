<?php

use App\Core\Content\Jobs\PublishScheduledEntries;
use App\Core\Media\Jobs\PruneMediaUploads;
use Illuminate\Support\Facades\Schedule;

/*
| The scheduler runs from one cron line, `* * * * * php artisan schedule:run` (docs/08), so it
| works on shared hosting without any background process.
*/

// Scheduled posts go live within a minute of their time. withoutOverlapping keeps a slow run
// from overlapping the next; the action itself is also safe to run twice.
Schedule::job(new PublishScheduledEntries)
    ->name('publish-scheduled-entries')
    ->everyMinute()
    ->withoutOverlapping();

// Chunked uploads left unfinished for a day are deleted with their parts (docs/07).
Schedule::job(new PruneMediaUploads)
    ->name('prune-media-uploads')
    ->hourly()
    ->withoutOverlapping();
