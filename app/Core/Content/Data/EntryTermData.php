<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\Term;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A category, tag or custom term attached to an entry. */
#[TypeScript]
final class EntryTermData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        /** The taxonomy key: `category`, `tag` or a module's own. */
        public string $taxonomy,
    ) {}

    /**
     * Needs the term's taxonomy loaded (`terms.taxonomy`), so a list does not query per term.
     */
    public static function fromModel(Term $term): self
    {
        return new self(
            id: (int) $term->id,
            name: $term->name,
            slug: $term->slug,
            taxonomy: $term->taxonomy->key,
        );
    }
}
