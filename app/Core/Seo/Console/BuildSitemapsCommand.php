<?php

declare(strict_types=1);

namespace App\Core\Seo\Console;

use App\Core\Seo\Actions\BuildSitemaps;
use Illuminate\Console\Command;

/** `php artisan sitemap:build`: writes the sitemap files now, without the queue (task 1.18). */
final class BuildSitemapsCommand extends Command
{
    protected $signature = 'sitemap:build';

    protected $description = 'Write sitemap.xml and its chunks to the public folder';

    public function handle(BuildSitemaps $build): int
    {
        $chunks = $build->handle();
        $this->info("Sitemap written: {$chunks} file(s) and the index.");

        return self::SUCCESS;
    }
}
