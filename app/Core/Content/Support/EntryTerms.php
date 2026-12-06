<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Term;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use Illuminate\Validation\ValidationException;

/**
 * Which terms an entry may carry (task 3.2): only terms of the taxonomies its content type uses.
 * Pages and posts share category, tag and the taxonomies made in the admin; a custom type uses
 * the ones it declares, which pages and posts then do not offer.
 */
final class EntryTerms
{
    public function __construct(private readonly ContentTypeRegistry $types) {}

    /**
     * @param  list<int>  $termIds  existing term ids (the request checked they exist)
     *
     * @throws ValidationException on `terms` when a term belongs to a taxonomy the type does not use
     */
    public function assertAllowed(ContentType $type, array $termIds): void
    {
        if (count($this->allowed($type, $termIds)) !== count(array_unique($termIds))) {
            throw ValidationException::withMessages([
                'terms' => [__('Some of the chosen terms cannot be used for this kind of content.')],
            ]);
        }
    }

    /**
     * The ids among these that still exist and that the type may use, in the order given.
     *
     * @param  list<int>  $termIds
     * @return list<int>
     */
    public function allowed(ContentType $type, array $termIds): array
    {
        if ($termIds === []) {
            return [];
        }

        $keys = Term::query()
            ->join('taxonomies', 'taxonomies.id', '=', 'terms.taxonomy_id')
            ->whereIn('terms.id', $termIds)
            ->pluck('taxonomies.key', 'terms.id');

        $allowed = [];
        foreach (array_unique($termIds) as $id) {
            $key = $keys[$id] ?? null;
            if (is_string($key) && $this->types->allowsTaxonomy($type, $key)) {
                $allowed[] = $id;
            }
        }

        return $allowed;
    }
}
