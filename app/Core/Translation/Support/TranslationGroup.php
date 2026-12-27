<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\Content\Models\Entry;
use App\Core\I18n\Locale;

/** The entry in the main language and its translations. Only the main language is translated from. */
final class TranslationGroup
{
    /** The group's entry in the main language, trashed or not; null when there is none. */
    public static function source(Entry $entry): ?Entry
    {
        if ($entry->locale->isDefault()) {
            return $entry;
        }

        return $entry->translation_key === null
            ? null
            : Entry::withTrashed()->where('translation_key', $entry->translation_key)->where('locale', Locale::default()->value)->first();
    }

    /**
     * @return array<string, Entry> by language, trashed ones included
     */
    public static function translations(Entry $source): array
    {
        if ($source->translation_key === null) {
            return [];
        }

        return Entry::withTrashed()
            ->where('translation_key', $source->translation_key)
            ->whereKeyNot($source->id)
            ->orderBy('id')
            ->get()
            ->keyBy(fn (Entry $entry): string => $entry->locale->value)
            ->all();
    }
}
