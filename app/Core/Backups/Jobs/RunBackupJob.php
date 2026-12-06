<?php

declare(strict_types=1);

namespace App\Core\Backups\Jobs;

use App\Core\Backups\Actions\CreateBackup;
use App\Core\Backups\Exceptions\BackupFailed;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Makes a backup from the queue (docs/07: slow work never runs in a web request). Scheduled
 * daily in routes/console.php, and queued by "Back up now" with the user who asked. A failure is
 * already recorded (backups screen, site health, activity log), so the job does not fail again
 * and fill the failed-jobs table.
 */
final class RunBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(private readonly ?int $userId = null) {}

    public function handle(CreateBackup $create): void
    {
        $actor = $this->userId === null ? null : User::query()->find($this->userId);

        try {
            $create->handle($actor);
        } catch (BackupFailed) {
            // Recorded by CreateBackup.
        }
    }
}
