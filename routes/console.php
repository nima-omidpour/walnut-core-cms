<?php

use App\Core\Backups\Jobs\RunBackupJob;
use App\Core\Content\Jobs\PublishScheduledEntries;
use App\Core\Dashboard\Widgets\HealthWidget;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Media\Jobs\PruneMediaUploads;
use App\Core\Redirects\Jobs\PruneNotFoundLog;
use App\Core\Security\Jobs\ProbeMediaFolderJob;
use App\Core\Seo\Jobs\BuildSitemapsJob;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
| The scheduler runs from one cron line, `* * * * * php artisan schedule:run` (docs/08), so it
| works on shared hosting without any background process.
|
| Never use Schedule::command or Schedule::exec here: they start a new process with proc_open,
| which many shared hosts disable, and the task then fails every time. Commands run inside the
| scheduler's own process instead, through $artisan below.
*/

/**
 * A scheduler callback that runs an Artisan command in this process.
 *
 * @param  array<string, mixed>  $parameters
 */
$artisan = fn (string $command, array $parameters = []): Closure => fn (): int => Artisan::call($command, $parameters);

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

// The file store of the guest page cache deletes nothing by itself: expired pages go, and the
// oldest above walnut.page_cache.max_pages.
Schedule::call($artisan('page-cache:prune'))
    ->name('prune-page-cache')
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

// Data retention (docs/07, task 2.5): nothing personal or sensitive is kept longer than needed.
// Activity log entries after config('activitylog.delete_records_older_than_days') (365 days),
// expired password reset tokens, failed jobs after 30 days (their payloads can hold personal
// data), and models that declare their own retention with the Prunable trait.
Schedule::call($artisan('activitylog:clean', ['--force' => true]))
    ->name('prune-activity-log')
    ->daily()
    ->withoutOverlapping();

Schedule::call($artisan('auth:clear-resets'))
    ->name('prune-password-resets')
    ->daily()
    ->withoutOverlapping();

Schedule::call($artisan('queue:prune-failed', ['--hours' => 720]))
    ->name('prune-failed-jobs')
    ->daily()
    ->withoutOverlapping();

Schedule::call($artisan('model:prune'))
    ->name('prune-models')
    ->daily()
    ->withoutOverlapping();

// What visitors sent through forms, with their files, after the retention period (180 days by
// default, a setting). model:prune only finds app/Models by itself, so core models are named.
Schedule::call($artisan('model:prune', ['--model' => [FormSubmission::class]]))
    ->name('prune-form-submissions')
    ->daily()
    ->withoutOverlapping();

// The daily encrypted backup of the database and media (docs/07, task 2.7), queued like other slow
// work. Without BACKUP_ARCHIVE_PASSWORD it records a failure instead, which the health card shows.
Schedule::job(new RunBackupJob)
    ->name('run-backup')
    ->dailyAt((string) config('walnut.backups.schedule_at', '00:30'))
    ->withoutOverlapping();

// The site health card's media folder check: proves an uploaded .php file cannot run (docs/07).
Schedule::job(new ProbeMediaFolderJob)
    ->name('probe-media-folder')
    ->hourly();

// Shared hosting cannot keep a queue worker running, so the cron line also works the queue
// (docs/08, docs/11): a worker starts every minute, handles what is waiting (image conversions,
// sitemaps, cache purges, search indexing, email), and stops when the queue is empty or after
// 50 seconds, before the next minute's worker. This is declared last so the tasks above are
// started first. Only for the database queue: with Redis a VPS runs its own workers
// (Supervisor/Horizon). The 2-minute overlap lock means a crashed run cannot block the next
// ones for long (the default lock lasts 24 hours).
Schedule::call($artisan('queue:work', [
    '--stop-when-empty' => true,
    '--max-time' => 50,
    '--tries' => 3,
    '--memory' => 128,
]))
    ->name('queue-worker')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->when(fn (): bool => config('queue.default') === 'database');
