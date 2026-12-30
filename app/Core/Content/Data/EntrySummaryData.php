<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Term;
use App\Core\I18n\Locale;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An entry in a list: everything a list row needs, without the content blocks and custom
 * fields (those come with EntryData). Timestamps are ISO 8601 strings in UTC.
 */
#[TypeScript]
final class EntrySummaryData extends Data
{
    /**
     * @param  list<EntryTermData>  $terms
     * @param  list<Locale>  $outdated_translations
     */
    public function __construct(
        public int $id,
        /** The content type's name. */
        public string $type,
        public Locale $locale,
        public string $title,
        public string $slug,
        public EntryStatus $status,
        public ?string $excerpt,
        public ?int $parent_id,
        public ?EntryAuthorData $author,
        public array $terms,
        public ?string $published_at,
        public ?string $created_at,
        public ?string $updated_at,
        /** Set when the entry is in the trash. */
        public ?string $deleted_at,
        public EntryAbilitiesData $abilities,
        /** A translation whose main-language entry changed since (ADR 0021). */
        public bool $translation_outdated = false,
        /** For a main-language entry: the languages whose translation is outdated. */
        public array $outdated_translations = [],
    ) {}

    /**
     * Needs `author`, `terms.taxonomy` and `translationState` loaded, and `translations` with only
     * the outdated ones.
     */
    public static function fromModel(Entry $entry, ?User $viewer): self
    {
        $author = $entry->author;

        return new self(
            id: (int) $entry->id,
            type: $entry->type,
            locale: $entry->locale,
            title: $entry->title,
            slug: $entry->slug,
            status: $entry->status,
            excerpt: $entry->excerpt,
            parent_id: $entry->parent_id,
            author: $author === null ? null : EntryAuthorData::fromModel($author),
            terms: array_values($entry->terms->map(fn (Term $term): EntryTermData => EntryTermData::fromModel($term))->all()),
            published_at: $entry->published_at?->toIso8601String(),
            created_at: $entry->created_at?->toIso8601String(),
            updated_at: $entry->updated_at?->toIso8601String(),
            deleted_at: $entry->deleted_at?->toIso8601String(),
            abilities: EntryAbilitiesData::for($entry, $viewer),
            translation_outdated: $entry->translationState->outdated ?? false,
            outdated_translations: $entry->locale->isDefault()
                ? array_values($entry->translations->map(fn (Entry $translation): Locale => $translation->locale)->all())
                : [],
        );
    }
}
