<?php

declare(strict_types=1);

namespace App\Core\Seo\Support;

/**
 * Open Graph and structured data need full addresses; media URLs may be paths on this site.
 */
final class AbsoluteUrl
{
    public static function of(string $url): string
    {
        return preg_match('#^https?://#i', $url) === 1 ? $url : url($url);
    }
}
