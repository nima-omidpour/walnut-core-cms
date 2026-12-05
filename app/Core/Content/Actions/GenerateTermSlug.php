<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Term;
use App\Core\Content\Support\SlugNormalizer;
use App\Core\Content\Support\UniqueSlug;

/**
 * A term's slug: the typed slug or the name, normalised like entry slugs (docs/03) and unique
 * within its taxonomy (`-2`, `-3`, ...). A name with nothing usable falls back to `term`.
 */
final class GenerateTermSlug
{
    private const PREFIX = 95;

    public function __construct(
        private readonly SlugNormalizer $normalizer,
        private readonly UniqueSlug $uniqueSlug,
    ) {}

    public function handle(string $source, int $taxonomyId, ?int $ignoreId = null): string
    {
        $base = $this->normalizer->normalize($source);
        if ($base === '') {
            $base = 'term';
        }

        $taken = Term::query()
            ->where('taxonomy_id', $taxonomyId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            // The base holds only letters, digits and dashes, so it needs no LIKE escaping.
            ->where('slug', 'like', mb_substr($base, 0, self::PREFIX, 'UTF-8').'%')
            ->pluck('slug');

        return $this->uniqueSlug->pick($base, $taken->all());
    }
}
