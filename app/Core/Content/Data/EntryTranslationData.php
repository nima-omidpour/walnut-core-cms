<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\I18n\Locale;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The same entry in another language (ADR 0020). */
#[TypeScript]
final class EntryTranslationData extends Data
{
    public function __construct(
        public int $id,
        public Locale $locale,
        public string $title,
        public EntryStatus $status,
        public bool $trashed,
    ) {}

    /**
     * The other languages of an entry, those in the trash included.
     *
     * @return list<self>
     */
    public static function listFor(Entry $entry): array
    {
        if ($entry->translation_key === null) {
            return [];
        }

        return array_values(Entry::withTrashed()
            ->where('translation_key', $entry->translation_key)
            ->whereKeyNot($entry->id)
            ->orderBy('id')
            ->get(['id', 'locale', 'title', 'status', 'deleted_at'])
            ->map(fn (Entry $other): self => new self((int) $other->id, $other->locale, $other->title, $other->status, $other->trashed()))
            ->all());
    }
}
