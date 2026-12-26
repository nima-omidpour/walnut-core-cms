<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\Term;
use App\Core\Content\Models\TermTranslation;
use App\Core\Seo\Data\SeoMetaData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One term with everything the term form edits, its SEO fields included. */
#[TypeScript]
final class TermData extends Data
{
    /**
     * @param  list<TermTranslationData>  $translations  its texts in the additional languages
     */
    public function __construct(
        public int $id,
        public int $taxonomy_id,
        public ?int $parent_id,
        public string $name,
        public string $slug,
        public ?string $description,
        public int $position,
        public SeoMetaData $seo,
        public array $translations = [],
    ) {}

    /** Loads its SEO row when missing. */
    public static function fromModel(Term $term): self
    {
        $term->loadMissing(['seo', 'translations']);

        return new self(
            id: (int) $term->id,
            taxonomy_id: (int) $term->taxonomy_id,
            parent_id: $term->parent_id === null ? null : (int) $term->parent_id,
            name: $term->name,
            slug: $term->slug,
            description: $term->description,
            position: (int) $term->position,
            seo: SeoMetaData::fromModel($term->seo),
            translations: array_values($term->translations->map(fn (TermTranslation $translation): TermTranslationData => TermTranslationData::fromModel($translation))->all()),
        );
    }
}
