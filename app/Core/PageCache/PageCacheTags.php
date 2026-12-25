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

    private bool $storable = true;

    /** @var array<string, array{class: class-string<FreshText>, data: array<string, int|string>}> */
    private array $fresh = [];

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

    /** Keeps this page out of the cache, for example when it answers a second spelling of an address. */
    public function doNotStore(): void
    {
        $this->storable = false;
    }

    public function storable(): bool
    {
        return $this->storable;
    }

    /**
     * Notes that `$text`, which must be unique in the page, is for one visitor only: a stored copy
     * of the page is served with a new text from `$class` in its place.
     *
     * @param  class-string<FreshText>  $class
     * @param  array<string, int|string>  $data
     */
    public function refresh(string $text, string $class, array $data): void
    {
        $this->fresh[$text] = ['class' => $class, 'data' => $data];
    }

    /**
     * @return array<string, array{class: class-string<FreshText>, data: array<string, int|string>}>
     */
    public function fresh(): array
    {
        return $this->fresh;
    }
}
