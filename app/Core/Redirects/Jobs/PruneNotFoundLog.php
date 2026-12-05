<?php

declare(strict_types=1);

namespace App\Core\Redirects\Jobs;

use App\Core\Redirects\Actions\PruneNotFoundLog as PruneAction;

/** Trims the 404 log (PruneNotFoundLog). Runs daily from the scheduler. */
final class PruneNotFoundLog
{
    public function handle(PruneAction $prune): void
    {
        $prune->handle();
    }
}
