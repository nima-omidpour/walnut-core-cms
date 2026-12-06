<?php

declare(strict_types=1);

namespace App\Core\PageCache;

/**
 * What the page being rendered shows, collected while it renders (one instance per request):
 * the entries, terms and lists it depends on. CacheGuestPages stores the page with these tags,
 * and a change to any of them makes it stale (PageCache::invalidate).
 */
final class PageCacheTags
{
    /** @var array<string, true> */
    private array $tags = [];

    public function add(string ...$tags): void
    {
        foreach ($tags as $tag) {
            $this->tags[$tag] = true;
        }
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return array_keys($this->tags);
    }
}
