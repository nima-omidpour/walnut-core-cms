<?php

declare(strict_types=1);

namespace App\Core\PageCache\Console;

use App\Core\PageCache\PageCache;
use Illuminate\Console\Command;

/**
 * `php artisan page-cache:prune`, hourly (routes/console.php): the file store never deletes an
 * expired page by itself, and nothing else limits how many pages it holds.
 */
final class PrunePageCacheCommand extends Command
{
    protected $signature = 'page-cache:prune';

    protected $description = 'Delete expired pages from the guest page cache, and the oldest above its limit';

    public function handle(PageCache $cache): int
    {
        $this->info($cache->prune().' stored pages deleted.');

        return self::SUCCESS;
    }
}
