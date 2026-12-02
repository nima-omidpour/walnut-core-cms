<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

use App\Core\Content\Models\Entry;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Base for the entry events. They are dispatched only once the database transaction that made
 * the change has committed, so a listener (cache purge, sitemap, search index) never acts on a
 * change that was rolled back. Listeners doing slow work should be queued.
 */
abstract class EntryEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Entry $entry) {}
}
