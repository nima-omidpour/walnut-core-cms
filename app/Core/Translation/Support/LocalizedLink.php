<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryUrl;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteUrl;

/**
 * A link of the main language as a translation should have it: `/about` becomes the address of
 * that page's translation, or `/en/about`. Other sites, files, mail and phone links stay.
 */
final class LocalizedLink
{
    /** @var array<string, string> */
    private array $known = [];

    public function to(string $href, Locale $locale): string
    {
        return $this->known[$locale->value.' '.$href] ??= $this->localize($href, $locale);
    }

    private function localize(string $href, Locale $locale): string
    {
        if (! str_starts_with($href, '/') || str_starts_with($href, '//') || str_starts_with($href, '/\\')) {
            return $href;
        }

        preg_match('/^([^?#]*)(.*)$/s', $href, $parts);
        [$path, $rest] = [$parts[1] ?? $href, $parts[2] ?? ''];
        $segments = explode('/', trim($path, '/'));
        $last = rawurldecode((string) end($segments));

        // A file (it has an extension) or the storage folder is the same in every language, and an
        // address that names a language already leads where it should.
        if ($segments[0] === 'storage' || str_contains($last, '.') || in_array($segments[0], array_column(Locale::cases(), 'value'), true)) {
            return $href;
        }

        return ($this->translated($path, $last, $locale) ?? SiteUrl::path($path, $locale)).$rest;
    }

    private function translated(string $path, string $slug, Locale $locale): ?string
    {
        if ($slug === '') {
            return null;
        }

        $sources = Entry::query()
            ->where('slug', $slug)
            ->where('locale', Locale::default()->value)
            ->whereNotNull('translation_key')
            ->limit(10)
            ->get();
        foreach ($sources as $source) {
            if (rawurldecode(EntryUrl::path($source)) !== rawurldecode(rtrim($path, '/'))) {
                continue;
            }
            $translation = $source->translations()->where('locale', $locale->value)->first();

            return $translation === null ? null : EntryUrl::path($translation);
        }

        return null;
    }
}
