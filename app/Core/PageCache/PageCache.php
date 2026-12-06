<?php

declare(strict_types=1);

namespace App\Core\PageCache;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The guest page cache (task 1.19, docs/07): whole HTML pages for visitors who are not signed
 * in, in their own cache store (`walnut.page_cache.store`: the `pages` file store by default,
 * Redis on a VPS).
 *
 * Invalidation works the same on every driver, without cache tags. Each page is stored with
 * the time its rendering started and its tags (`site`, `lists`, `entry:{id}`, `term:{id}`).
 * Invalidating a tag stores the current time under it. A page is served only while every one of
 * its tags was last invalidated before the page started rendering, so a change committed while a
 * page was rendering also makes that page stale. A tag that was never invalidated counts as
 * invalidated at the store's epoch, which is set the first time it is needed; an emptied store
 * gets a new epoch, which makes every older page stale.
 *
 * Every page has the `site` tag: `flush()` makes every page stale (settings, menus, media,
 * modules, deploys).
 */
final class PageCache
{
    /** Every page: settings, menus, media, theme, modules. */
    public const SITE = 'site';

    /** Lists of entries: the home page, blog, category, tag, author and date archives. */
    public const LISTS = 'lists';

    /** Bigger pages are not stored. */
    public const MAX_BYTES = 2_000_000;

    private const PREFIX = 'walnut:page:';

    private const EPOCH = 'walnut:page:epoch';

    /** Headers never stored with a page. */
    private const DROPPED_HEADERS = ['set-cookie', 'date', 'x-page-cache'];

    public function __construct(private readonly CacheFactory $cache) {}

    public static function entry(int $id): string
    {
        return 'entry:'.$id;
    }

    public static function term(int $id): string
    {
        return 'term:'.$id;
    }

    public function enabled(): bool
    {
        return (bool) config('walnut.page_cache.enabled', true);
    }

    /**
     * The key of the page a request asks for, or null when it must not be cached. Built from
     * the scheme, the APP_URL host (a request for another host is never cached, so a forged
     * Host header cannot poison the cache), the decoded path and the allow-listed query
     * parameters; every other parameter (utm_*, fbclid...) is ignored.
     */
    public function key(Request $request): ?string
    {
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($host === '' || strtolower($request->getHost()) !== $host) {
            return null;
        }

        $all = $request->query->all();
        $query = [];
        foreach ((array) config('walnut.page_cache.query', ['page']) as $name) {
            if (! is_string($name) || ! array_key_exists($name, $all)) {
                continue;
            }
            if (! is_string($all[$name])) {
                return null;
            }
            $query[$name] = $all[$name];
        }
        ksort($query);

        $address = ($request->isSecure() ? 'https' : 'http').'://'.$host.rawurldecode($request->getPathInfo()).'?'.http_build_query($query);

        return self::PREFIX.'p:'.hash('sha256', $address);
    }

    /** The stored page, if it is still fresh. */
    public function get(string $key): ?Response
    {
        $page = $this->store()->get($key);
        if (! is_array($page) || ! is_string($page['content'] ?? null) || ! is_array($page['headers'] ?? null)
            || ! is_array($page['tags'] ?? null) || ! is_float($page['rendered_at'] ?? null)) {
            return null;
        }

        /** @var list<string> $tags */
        $tags = $page['tags'];
        foreach ($this->invalidatedAt($tags) as $time) {
            if ($time >= $page['rendered_at']) {
                return null;
            }
        }

        /** @var array<string, list<string|null>> $headers */
        $headers = $page['headers'];

        return new Response($page['content'], 200, $headers);
    }

    /**
     * Marks the start of a render: the time to pass to put(). The epoch is set first, so a page
     * rendered into a fresh store is not taken for stale on its first read.
     */
    public function start(): float
    {
        $this->epoch();

        return microtime(true);
    }

    /**
     * Stores a page rendered from `$renderedAt` on (microtime), with what it shows.
     *
     * @param  list<string>  $tags
     */
    public function put(string $key, SymfonyResponse $response, array $tags, float $renderedAt): void
    {
        $content = $response->getContent();
        if (! is_string($content)) {
            return;
        }

        $headers = [];
        foreach ($response->headers->allPreserveCaseWithoutCookies() as $name => $values) {
            if (! in_array(strtolower($name), self::DROPPED_HEADERS, true)) {
                $headers[$name] = $values;
            }
        }

        $this->store()->put($key, [
            'content' => $content,
            'headers' => $headers,
            'tags' => array_values(array_unique([self::SITE, ...$tags])),
            'rendered_at' => $renderedAt,
        ], max(60, (int) config('walnut.page_cache.ttl', 86400)));
    }

    /** Makes every page that shows one of these stale. */
    public function invalidate(string ...$tags): void
    {
        $now = microtime(true);
        foreach (array_unique($tags) as $tag) {
            $this->store()->forever(self::PREFIX.'v:'.$tag, $now);
        }
    }

    /** Makes every page stale. */
    public function flush(): void
    {
        $this->invalidate(self::SITE);
    }

    /**
     * Empties the page store when it is a store of its own (frees the disk); otherwise only
     * makes every page stale, so the application's other cached data stays.
     */
    public function clear(): void
    {
        if ($this->storeName() !== config('cache.default')) {
            $this->store()->clear();
        }
        $this->flush();
    }

    /**
     * When each tag was last invalidated.
     *
     * @param  list<string>  $tags
     * @return list<float>
     */
    private function invalidatedAt(array $tags): array
    {
        $keys = array_map(fn (string $tag): string => self::PREFIX.'v:'.$tag, $tags);
        $values = $this->store()->many([...$keys, self::EPOCH]);

        $epoch = $values[self::EPOCH] ?? null;
        if (! is_float($epoch)) {
            $epoch = $this->epoch();
        }

        $times = [];
        foreach ($keys as $key) {
            $time = $values[$key] ?? null;
            $times[] = is_float($time) ? $time : $epoch;
        }

        return $times;
    }

    /** The store's epoch, set now if it has none (a fresh or emptied store). */
    private function epoch(): float
    {
        $epoch = $this->store()->get(self::EPOCH);
        if (is_float($epoch)) {
            return $epoch;
        }

        // Two requests may both set it; the later time wins, which can only cost a miss.
        $epoch = microtime(true);
        $this->store()->forever(self::EPOCH, $epoch);

        return $epoch;
    }

    private function storeName(): string
    {
        return (string) config('walnut.page_cache.store', 'pages');
    }

    private function store(): Repository
    {
        return $this->cache->store($this->storeName());
    }
}
