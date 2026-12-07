<?php

declare(strict_types=1);

namespace App\Core\System\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Content\Actions\RenderEntryContent;
use App\Core\PageCache\PageCache;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as Artisan;

/**
 * "Clear cache" on the system screen (task 3.10, ADR 0017): the guest page cache, the rendered
 * content of entries and the compiled views. The rest of the application cache is left alone on
 * purpose: it holds the sign-in rate limits and cooldowns (docs/07), which a button must not reset.
 */
final class ClearCaches
{
    public function __construct(
        private readonly PageCache $pages,
        private readonly RenderEntryContent $content,
        private readonly Artisan $artisan,
    ) {}

    public function handle(User $actor): void
    {
        $this->content->forgetAll();
        $this->pages->clear();
        $this->artisan->call('view:clear');

        ActivityLog::record(ActivityLog::SYSTEM, 'cache_cleared', null, '', [], $actor);
    }
}
