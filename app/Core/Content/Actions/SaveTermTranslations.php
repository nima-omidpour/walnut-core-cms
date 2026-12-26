<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Term;
use App\Core\Content\Models\TermTranslation;
use App\Core\Content\Support\SlugNormalizer;
use App\Core\Content\Support\UniqueSlug;
use App\Core\I18n\Locale;

/**
 * Saves a term's name, slug and description in additional languages (ADR 0020). Only the languages
 * given change; an empty name removes that language's translation. Without a slug, a new
 * translation gets one from its name and an existing one keeps its own.
 */
final class SaveTermTranslations
{
    private const PREFIX = 95;

    public function __construct(
        private readonly SlugNormalizer $normalizer,
        private readonly UniqueSlug $uniqueSlug,
    ) {}

    /**
     * @param  list<array{locale: Locale, name: string|null, slug?: string|null, description?: string|null}>  $translations  validated
     */
    public function handle(Term $term, array $translations): void
    {
        foreach ($translations as $data) {
            $locale = $data['locale'];
            if ($locale->isDefault()) {
                continue;
            }

            $existing = TermTranslation::query()->where('term_id', $term->id)->where('locale', $locale->value)->first();
            $name = trim((string) $data['name']);
            if ($name === '') {
                $existing?->delete();

                continue;
            }

            $wanted = trim((string) ($data['slug'] ?? ''));
            $source = $wanted !== '' ? $wanted : ($existing->slug ?? $name);
            $description = trim((string) ($data['description'] ?? ''));

            $translation = $existing ?? new TermTranslation(['term_id' => $term->id, 'locale' => $locale]);
            $translation->taxonomy_id = (int) $term->taxonomy_id;
            $translation->name = $name;
            $translation->slug = $this->slug($source, $term, $locale);
            $translation->description = $description !== '' ? $description : null;
            $translation->save();
        }

        $term->unsetRelation('translations');
    }

    private function slug(string $source, Term $term, Locale $locale): string
    {
        $base = $this->normalizer->normalize($source, locale: $locale);
        if ($base === '') {
            $base = 'term';
        }

        $taken = TermTranslation::query()
            ->where('taxonomy_id', $term->taxonomy_id)
            ->where('locale', $locale->value)
            ->where('term_id', '!=', $term->id)
            // The base holds only letters, digits and dashes, so it needs no LIKE escaping.
            ->where('slug', 'like', mb_substr($base, 0, self::PREFIX, 'UTF-8').'%')
            ->pluck('slug');

        return $this->uniqueSlug->pick($base, array_values($taken->all()));
    }
}
