<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

use App\Core\Content\Models\Term;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** A term was deleted (the model keeps its id and slug). Dispatched once the change has committed. */
final class TermDeleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Term $term) {}
}
