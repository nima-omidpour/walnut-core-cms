<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Term;
use App\Core\I18n\Locale;
use App\Core\Seo\Data\SeoMetaData;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry for the editor: the list fields plus content blocks, custom fields and template.
 * Send `updated_at` back with an update to get a 409 instead of overwriting a newer save.
 */
#[TypeScript]
final class EntryData extends Data
{
    /**
     * @param  list<mixed>  $content  blocks, at their current versions (ADR 0007)
     * @param  array<string, mixed>|null  $fields  custom-type fields
     * @param  list<EntryTermData>  $terms
     * @param  list<EntryTranslationData>  $translations  the entry in the site's other languages
     */
    public function __construct(
        public int $id,
        /** The content type's name: page, post or a custom type (GET /content-types). */
        public string $type,
        public Locale $locale,
        public string $title,
        public string $slug,
        public EntryStatus $status,
        public ?string $excerpt,
        public array $content,
        public ?array $fields,
        public ?int $parent_id,
        public ?string $template,
        public ?EntryAuthorData $author,
        public array $terms,
        public SeoMetaData $seo,
        public ?string $published_at,
        public ?string $created_at,
        public ?string $updated_at,
        public ?string $deleted_at,
        public EntryAbilitiesData $abilities,
        public array $translations = [],
    ) {}

    /**
     * Loads what it needs (author, terms with their taxonomy, SEO fields) when it is missing.
     */
    public static function fromModel(Entry $entry, ?User $viewer): self
    {
        $entry->loadMissing(['author', 'terms.taxonomy', 'seo']);
        $author = $entry->author;

        return new self(
            id: (int) $entry->id,
            type: $entry->type,
            locale: $entry->locale,
            title: $entry->title,
            slug: $entry->slug,
            status: $entry->status,
            excerpt: $entry->excerpt,
            // Upgraded to the current block versions, so the editor only knows one format.
            content: array_values(app(BlockMigrator::class)->upgrade($entry->content ?? [])),
            fields: $entry->fields,
            parent_id: $entry->parent_id,
            template: $entry->template,
            author: $author === null ? null : EntryAuthorData::fromModel($author),
            terms: array_values($entry->terms->map(fn (Term $term): EntryTermData => EntryTermData::fromModel($term))->all()),
            seo: SeoMetaData::fromModel($entry->seo),
            published_at: $entry->published_at?->toIso8601String(),
            created_at: $entry->created_at?->toIso8601String(),
            updated_at: $entry->updated_at?->toIso8601String(),
            deleted_at: $entry->deleted_at?->toIso8601String(),
            abilities: EntryAbilitiesData::for($entry, $viewer),
            translations: EntryTranslationData::listFor($entry),
        );
    }
}
