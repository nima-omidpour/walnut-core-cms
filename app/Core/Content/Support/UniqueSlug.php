<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

/**
 * Picks the first free slug: the base itself, else `base-2`, `base-3`, ... The base is shortened
 * when needed so the slug with its suffix still fits the column.
 */
final class UniqueSlug
{
    public function __construct(private readonly SlugNormalizer $normalizer) {}

    /**
     * @param  iterable<string>  $taken  slugs already in use (only those equal to the base or
     *                                   starting with `base-` matter)
     */
    public function pick(string $base, iterable $taken, int $maxLength = SlugNormalizer::MAX_LENGTH): string
    {
        $used = [];
        foreach ($taken as $slug) {
            $used[$slug] = true;
        }

        $base = $this->normalizer->truncate($base, $maxLength);
        if (! isset($used[$base])) {
            return $base;
        }

        for ($n = 2; ; $n++) {
            $suffix = '-'.$n;
            $candidate = $this->normalizer->truncate($base, $maxLength - strlen($suffix)).$suffix;
            if (! isset($used[$candidate])) {
                return $candidate;
            }
        }
    }
}
