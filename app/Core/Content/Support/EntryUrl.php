<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;

/**
 * The public address of an entry. Pages and posts both live at `/{slug}` (the editor shows the
 * same, resources/admin/src/features/entries/EditorSidebar.tsx); public routing comes with
 * task 1.15, which keeps this the one place that builds entry paths.
 */
final class EntryUrl
{
    public static function path(Entry $entry): string
    {
        return '/'.rawurlencode($entry->slug);
    }
}
