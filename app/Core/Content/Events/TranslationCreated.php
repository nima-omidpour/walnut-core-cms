<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

use App\Core\Content\Models\Entry;

/** A translation was started: `entry` is the new draft, a copy of `source` (ADR 0020). */
final class TranslationCreated extends EntryEvent
{
    public function __construct(Entry $entry, public readonly Entry $source)
    {
        parent::__construct($entry);
    }
}
