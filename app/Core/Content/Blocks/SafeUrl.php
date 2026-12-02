<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * The URL scheme allow-list for links in blocks: `http://`, `https://`, `mailto:`, `tel:`, and
 * links on this site (`/path`, `#anchor`, `?query`). Anything else, such as `javascript:`,
 * `data:` or `vbscript:` in any letter case, is refused. Control characters (including tabs
 * and line breaks, which browsers remove from inside a scheme) make the URL invalid.
 *
 * The admin has the same check (resources/admin/src/lib/safe-url.ts).
 */
final class SafeUrl
{
    public const MAX_LENGTH = 2048;

    private const ALLOWED = '#^(https?://[^\s/?\#]|mailto:|tel:|/|\#|\?)#i';

    public static function isAllowed(string $url): bool
    {
        if ($url === '' || strlen($url) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        return preg_match(self::ALLOWED, ltrim($url, ' ')) === 1;
    }
}
