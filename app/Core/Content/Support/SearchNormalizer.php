<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

/**
 * Persian normalisation for search (task 3.5), applied to the indexed text and to the query, so
 * both meet in one form: the letter, digit, diacritic and ZWNJ rules of {@see SlugNormalizer},
 * plus `آ` written as `ا` (people often type it that way). Only letters and digits remain,
 * separated by single spaces, which also removes MySQL's boolean-mode operators (docs/07).
 */
final class SearchNormalizer
{
    public function __construct(private readonly SlugNormalizer $slugs) {}

    public function normalize(string $text): string
    {
        return str_replace(['-', 'آ'], [' ', 'ا'], $this->slugs->normalize($text, PHP_INT_MAX));
    }

    /**
     * The text to index. A word written with a ZWNJ (`کتاب‌ها`) is split into its parts, and its
     * joined spelling (`کتابها`) is added too, so either way of typing it finds it.
     */
    public function forIndex(string $text): string
    {
        preg_match_all('/[\p{L}\p{M}]+(?:\x{200C}[\p{L}\p{M}]+)+/u', $text, $matches);

        $joined = array_unique(array_map(
            fn (string $word): string => $this->normalize(str_replace("\u{200C}", '', $word)),
            $matches[0],
        ));

        return trim($this->normalize($text).' '.implode(' ', $joined));
    }

    /**
     * The distinct words of a search query.
     *
     * @return list<string>
     */
    public function words(string $query, int $max): array
    {
        $words = array_filter(explode(' ', $this->normalize($query)), fn (string $word): bool => $word !== '');

        return array_slice(array_values(array_unique($words)), 0, $max);
    }
}
