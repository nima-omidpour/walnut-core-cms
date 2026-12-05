<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Seo\Data\SeoMetaData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The signed-in user's autosaved copy of a published or scheduled entry: the edits they have
 * not saved to the live entry yet. The editor offers to restore it.
 */
#[TypeScript]
final class EntryAutosaveData extends Data
{
    /**
     * @param  list<mixed>  $content  blocks, at their current versions (ADR 0007)
     * @param  array<string, mixed>|null  $fields
     * @param  list<int>  $terms  term ids
     */
    public function __construct(
        public string $title,
        public ?string $slug,
        public ?string $excerpt,
        public array $content,
        public ?array $fields,
        public array $terms,
        public SeoMetaData $seo,
        public ?string $saved_at,
    ) {}

    public static function fromModel(EntryAutosave $copy): self
    {
        return new self(
            title: $copy->title,
            slug: $copy->slug,
            excerpt: $copy->excerpt,
            content: array_values(app(BlockMigrator::class)->upgrade($copy->content ?? [])),
            fields: $copy->fields,
            terms: array_map('intval', $copy->terms ?? []),
            seo: SeoMetaData::fromArray($copy->seo),
            saved_at: $copy->updated_at?->toIso8601String(),
        );
    }
}
