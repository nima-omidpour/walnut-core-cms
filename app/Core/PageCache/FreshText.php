<?php

declare(strict_types=1);

namespace App\Core\PageCache;

/**
 * A piece of a page that every visitor needs their own copy of, such as a token that works once.
 * The page is still cached: PageCacheTags::refresh() notes the text it was rendered with, and the
 * guest page cache puts a new one in its place each time it serves the stored page.
 */
interface FreshText
{
    /**
     * A new text for the same place in the page. It is put into the HTML as it is, so it must need
     * no escaping.
     *
     * @param  array<string, int|string>  $data  what was given to PageCacheTags::refresh()
     */
    public static function freshText(array $data): string;
}
