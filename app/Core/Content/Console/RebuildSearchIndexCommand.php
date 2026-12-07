<?php

declare(strict_types=1);

namespace App\Core\Content\Console;

use App\Core\Content\Actions\RebuildSearchIndex;
use Illuminate\Console\Command;

/** Rebuilds the site search text of every entry, such as after restoring a database. */
final class RebuildSearchIndexCommand extends Command
{
    protected $signature = 'walnut:search-index';

    protected $description = 'Rebuild the site search index';

    public function handle(RebuildSearchIndex $rebuild): int
    {
        $after = 0;
        do {
            $after = $rebuild->handle($after);
        } while ($after !== null);

        $this->components->info('The search index was rebuilt.');

        return self::SUCCESS;
    }
}
