<?php

declare(strict_types=1);

namespace App\Core\Seo\Jobs;

use App\Core\Seo\Actions\BuildSitemaps;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Rebuilds the sitemap files (BuildSitemaps) in the background. Dispatched when something public
 * changes and once a day. While one is waiting in the queue another is not added, so a burst of
 * saves costs one rebuild; one dispatched after the run has started is queued again.
 */
final class BuildSitemapsJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 600;

    public function uniqueId(): string
    {
        return 'sitemaps';
    }

    public function handle(BuildSitemaps $build): void
    {
        $build->handle();
    }
}
