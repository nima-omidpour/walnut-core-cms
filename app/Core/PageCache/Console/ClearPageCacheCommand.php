<?php

declare(strict_types=1);

namespace App\Core\PageCache\Console;

use App\Core\PageCache\PageCache;
use Illuminate\Console\Command;

/** `php artisan page-cache:clear`: run after a deploy or a theme change (task 1.19). */
final class ClearPageCacheCommand extends Command
{
    protected $signature = 'page-cache:clear';

    protected $description = 'Empty the guest page cache';

    public function handle(PageCache $cache): int
    {
        $cache->clear();
        $this->info('The guest page cache is empty.');

        return self::SUCCESS;
    }
}
