<?php

declare(strict_types=1);

namespace App\Core\Security\Jobs;

use App\Core\Security\Actions\ProbeMediaFolder;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Runs the media folder probe from the queue (it waits on an HTTP request). Scheduled hourly in
 * routes/console.php.
 */
final class ProbeMediaFolderJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function handle(ProbeMediaFolder $probe): void
    {
        $probe->handle();
    }
}
