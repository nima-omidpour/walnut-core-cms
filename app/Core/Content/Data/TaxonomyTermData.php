<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\Term;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One term of a taxonomy, for pickers; `parent_id` nests categories. */
#[TypeScript]
final class TaxonomyTermData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?int $parent_id,
        /** Order among its siblings, 0 first. */
        public int $position,
    ) {}

    public static function fromModel(Term $term): self
    {
        return new self(
            id: (int) $term->id,
            name: $term->name,
            slug: $term->slug,
            parent_id: $term->parent_id === null ? null : (int) $term->parent_id,
            position: (int) $term->position,
        );
    }
}
