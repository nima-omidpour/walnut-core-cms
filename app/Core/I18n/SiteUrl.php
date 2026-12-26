<?php

declare(strict_types=1);

namespace App\Core\I18n;

/**
 * Public addresses in a language: `/blog` is `/blog` in the main language and `/ar/blog` in
 * Arabic. Without a language, the one of the page being shown.
 */
final class SiteUrl
{
    public static function path(string $path, ?Locale $locale = null): string
    {
        $prefix = ($locale ?? SiteLanguages::current())->pathPrefix();

        return $path === '/' && $prefix !== '' ? $prefix : $prefix.$path;
    }

    public static function to(string $path, ?Locale $locale = null): string
    {
        return url(self::path($path, $locale));
    }
}
