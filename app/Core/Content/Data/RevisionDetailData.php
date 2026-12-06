<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Models\Revision;
use App\Core\Content\Models\Term;
use App\Core\Seo\Data\SeoMetaData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A revision with everything it holds, for the side-by-side compare (task 3.1). The editor
 * compares it with the entry it already has loaded.
 */
#[TypeScript]
final class RevisionDetailData extends Data
{
    /**
     * @param  list<mixed>  $content  blocks, at their current versions (ADR 0007)
     * @param  array<string, mixed>|null  $fields
     * @param  list<EntryTermData>  $terms  the terms that still exist
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public ?string $excerpt,
        public array $content,
        public ?array $fields,
        public ?string $template,
        public array $terms,
        public SeoMetaData $seo,
        public ?EntryAuthorData $author,
        public ?string $created_at,
    ) {}

    public static function fromModel(Revision $revision): self
    {
        $snapshot = $revision->snapshot;
        $revision->loadMissing('user');
        $user = $revision->user;

        $termIds = array_map('intval', $snapshot['terms'] ?? []);
        $terms = $termIds === []
            ? []
            : Term::query()->with('taxonomy')->whereIn('id', $termIds)->orderBy('id')->get()
                ->map(fn (Term $term): EntryTermData => EntryTermData::fromModel($term))->all();

        return new self(
            id: (int) $revision->id,
            title: (string) ($snapshot['title'] ?? ''),
            slug: (string) ($snapshot['slug'] ?? ''),
            excerpt: $snapshot['excerpt'] ?? null,
            // Upgraded like the entry's own blocks, so both sides of the compare use one format.
            content: array_values(app(BlockMigrator::class)->upgrade($snapshot['content'] ?? [])),
            fields: $snapshot['fields'] ?? null,
            template: $snapshot['template'] ?? null,
            terms: array_values($terms),
            seo: SeoMetaData::fromArray($snapshot['seo'] ?? null),
            author: $user === null ? null : EntryAuthorData::fromModel($user),
            created_at: $revision->created_at?->toIso8601String(),
        );
    }
}
