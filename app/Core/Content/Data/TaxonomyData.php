<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A taxonomy (categories, tags or a module's own) with all its terms. */
#[TypeScript]
final class TaxonomyData extends Data
{
    /**
     * @param  list<TaxonomyTermData>  $terms
     */
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public bool $hierarchical,
        public array $terms,
    ) {}

    /**
     * Needs the terms loaded, so a list does not query per taxonomy.
     */
    public static function fromModel(Taxonomy $taxonomy): self
    {
        return new self(
            id: (int) $taxonomy->id,
            key: $taxonomy->key,
            name: $taxonomy->name,
            hierarchical: $taxonomy->hierarchical,
            terms: array_values($taxonomy->terms->map(fn (Term $term): TaxonomyTermData => TaxonomyTermData::fromModel($term))->all()),
        );
    }
}
