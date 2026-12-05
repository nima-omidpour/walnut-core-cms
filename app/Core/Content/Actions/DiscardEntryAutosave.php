<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Models\User;

/**
 * Throws away the user's autosaved copy of an entry ({@see AutosaveEntry}), when they choose to
 * keep the saved version instead. Safe to call when there is no copy.
 */
final class DiscardEntryAutosave
{
    public function handle(Entry $entry, User $actor): void
    {
        EntryAutosave::query()
            ->where('entry_id', $entry->id)
            ->where('user_id', $actor->id)
            ->delete();
    }
}
