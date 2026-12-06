<?php

use App\Core\Content\Jobs\PublishScheduledEntries;
use App\Core\Dashboard\Widgets\HealthWidget;
use App\Core\Media\Jobs\PruneMediaUploads;
use App\Core\Redirects\Jobs\PruneNotFoundLog;
use App\Core\Seo\Jobs\BuildSitemapsJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
| The scheduler runs from one cron line, `* * * * * php artisan schedule:run` (docs/08), so it
| works on shared hosting without any background process.
*/

// Proof that the scheduler runs, for the dashboard's site health card (task 1.21).
Schedule::call(fn () => Cache::put(HealthWidget::HEARTBEAT, now()->getTimestamp(), 3600))
    ->name('scheduler-heartbeat')
    ->everyMinute();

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

// The 404 log keeps the 5,000 paths seen most recently, none older than 90 days (task 1.17).
Schedule::job(new PruneNotFoundLog)
    ->name('prune-not-found-log')
    ->daily()
    ->withoutOverlapping();

// A daily rebuild catches what events miss: scheduled posts, a changed front page, new terms.
Schedule::job(new BuildSitemapsJob)
    ->name('build-sitemaps')
    ->daily()
    ->withoutOverlapping();

// Shared hosting cannot keep a queue worker running, so the cron line also works the queue
// (docs/08, docs/11): a worker starts every minute, handles what is waiting (image conversions,
// sitemaps, cache purges, search indexing, email), and stops when the queue is empty or after
// 50 seconds, before the next minute's worker. This is declared last so the tasks above are
// started first. Only for the database queue: with Redis a VPS runs its own workers
// (Supervisor/Horizon). The 2-minute overlap lock means a crashed run cannot block the next
// ones for long (the default lock lasts 24 hours).
Schedule::command('queue:work', ['--stop-when-empty', '--max-time=50', '--tries=3', '--memory=128'])
    ->name('queue-worker')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->when(fn (): bool => config('queue.default') === 'database');
