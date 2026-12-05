<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

use App\Core\Content\Models\Term;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** A term was changed. Dispatched once the change has committed. */
final class TermUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  string|null  $previousSlug  set when the slug changed (redirects, task 1.17)
     */
    public function __construct(
        public readonly Term $term,
        public readonly ?string $previousSlug = null,
    ) {}
}
