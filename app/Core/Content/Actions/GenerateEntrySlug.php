<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryUrl;
use App\Core\Content\Support\SlugNormalizer;
use App\Core\Content\Support\UniqueSlug;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\Locale;

/**
 * A normalised slug that is free for this type and locale, made from the title or from a slug
 * the editor typed. Trashed entries still hold their slugs (they can be restored), so they
 * count as taken. Pass the entry's own id when editing, so it keeps its slug.
 *
 * Two saves at the same moment can still pick the same slug; the unique index then rejects
 * the second, and the saving action retries (tasks 1.3, 1.4).
 */
final class GenerateEntrySlug
{
    private const PREFIX = 80;

    public function __construct(
        private readonly SlugNormalizer $normalizer,
        private readonly UniqueSlug $uniqueSlug,
        private readonly ContentTypeRegistry $types,
    ) {}

    /**
     * @param  ContentType|string  $type  the content type or its name
     */
    public function handle(string $source, ContentType|string $type, Locale $locale, ?int $ignoreId = null): string
    {
        $type = is_string($type) ? $this->types->resolve($type) : $type;
        $base = $this->normalizer->normalize($source, locale: $locale);

        // A title of only emoji or punctuation leaves nothing: fall back to the type (`post`).
        if ($base === '') {
            $base = $type->name;
        }

        $taken = Entry::withTrashed()
            ->where('type', $type->name)
            ->where('locale', $locale->value)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            // Every candidate starts with at least the base's first PREFIX characters: a long base
            // is shortened (at a dash, never below half the column) to make room for `-2`. The
            // base holds only letters, digits and dashes, so it needs no LIKE escaping.
            ->where('slug', 'like', mb_substr($base, 0, self::PREFIX, 'UTF-8').'%')
            ->pluck('slug');

        // Pages live at `/{slug}`: words the site uses for its own addresses, and the custom
        // content types' prefixes, count as taken.
        $reserved = $type->is(ContentType::PAGE) ? EntryUrl::takenPageSlugs() : [];

        return $this->uniqueSlug->pick($base, [...$taken->all(), ...$reserved]);
    }
}
