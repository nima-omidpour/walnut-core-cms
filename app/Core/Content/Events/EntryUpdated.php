<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

use App\Core\Content\Models\Entry;

/** An entry's content or settings changed. Status changes have their own events. */
final class EntryUpdated extends EntryEvent
{
    /**
     * @param  list<string>  $changed  the attributes that changed (never their values)
     * @param  string|null  $previousSlug  set when the slug changed (redirects, task 1.17)
     */
    public function __construct(
        Entry $entry,
        public readonly array $changed,
        public readonly ?string $previousSlug = null,
    ) {
        parent::__construct($entry);
    }
}
