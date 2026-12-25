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

    /** The end date Laravel's file store writes for values kept forever (tags, the epoch). */
    private const FOREVER = 9999999999;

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
     * the scheme, the APP_URL host, the decoded path and the allow-listed query parameters;
     * every other parameter (utm_*, fbclid...) is ignored.
     *
     * A request for another host, port or base path (`/index.php/blog`) is never cached: links in
     * the page could be built from it, so a forged Host header could poison the cache.
     */
    public function key(Request $request): ?string
    {
        $host = $this->host();
        if ($host === null || strtolower($request->getHttpHost()) !== $host
            || rtrim($request->getBaseUrl(), '/') !== rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/')) {
            return null;
        }

        $all = $request->query->all();
        $query = [];
        foreach ((array) config('walnut.page_cache.query', ['page']) as $name) {
            if (! is_string($name) || ! array_key_exists($name, $all)) {
                continue;
            }
            // Only what a list page accepts (PageNumber); anything else is a 404 or an address
            // that does not use the parameter.
            if (! is_string($all[$name]) || ($name === 'page' && preg_match('/^[1-9][0-9]{0,5}$/', $all[$name]) !== 1)) {
                return null;
            }
            $query[$name] = $all[$name];
        }
        ksort($query);

        // "/about" and "/about/" are the same page.
        $path = '/'.trim(rawurldecode($request->getPathInfo()), '/');
        $address = ($request->isSecure() ? 'https' : 'http').'://'.$host.$path.'?'.http_build_query($query);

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

        return new Response($this->freshen($page['content'], $page['fresh'] ?? []), 200, $headers);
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
     * @param  array<string, array{class: class-string<FreshText>, data: array<string, int|string>}>  $fresh  PageCacheTags::fresh()
     */
    public function put(string $key, SymfonyResponse $response, array $tags, float $renderedAt, array $fresh = []): void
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
            'fresh' => $fresh,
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
     * Deletes expired pages, then the oldest above `walnut.page_cache.max_pages`. Only for a file
     * store of its own; Redis does both by itself. Tag times and the epoch are never deleted:
     * without them a stale page would count as fresh again. Returns how many files went.
     */
    public function prune(): int
    {
        $store = config('cache.stores.'.$this->storeName());
        $path = is_array($store) && ($store['driver'] ?? null) === 'file' ? ($store['path'] ?? null) : null;
        if (! is_string($path) || ! is_dir($path) || $this->storeName() === config('cache.default')) {
            return 0;
        }

        $now = time();
        $deleted = 0;
        $kept = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            // Laravel names cache files by a hash and writes the end time first; leave anything else.
            if (! $file->isFile() || preg_match('/^[a-f0-9]{40}$/', $file->getFilename()) !== 1) {
                continue;
            }
            $head = @file_get_contents($file->getPathname(), false, null, 0, 10);
            if (! is_string($head) || ! ctype_digit($head) || strlen($head) !== 10 || (int) $head === self::FOREVER) {
                continue;
            }
            if ((int) $head <= $now) {
                $deleted += (int) @unlink($file->getPathname());
            } else {
                // The end time is the time it was stored plus the same number of seconds for all.
                $kept[$file->getPathname()] = (int) $head;
            }
        }

        $over = count($kept) - max(1, (int) config('walnut.page_cache.max_pages', 20000));
        if ($over > 0) {
            asort($kept);
            foreach (array_slice(array_keys($kept), 0, $over) as $oldest) {
                $deleted += (int) @unlink($oldest);
            }
        }

        return $deleted;
    }

    /** The host of APP_URL, with its port when that is not the scheme's own. */
    private function host(): ?string
    {
        $url = parse_url((string) config('app.url'));
        if (! is_array($url) || ($url['host'] ?? '') === '') {
            return null;
        }

        $port = $url['port'] ?? null;
        $usual = strtolower($url['scheme'] ?? 'http') === 'https' ? 443 : 80;

        return strtolower($url['host']).($port === null || $port === $usual ? '' : ':'.$port);
    }

    /** The stored HTML with a new text in place of each one that works for one visitor only. */
    private function freshen(string $content, mixed $fresh): string
    {
        $replace = [];
        foreach (is_array($fresh) ? $fresh : [] as $text => $source) {
            $class = $source['class'] ?? null;
            if (is_string($class) && is_subclass_of($class, FreshText::class)) {
                $replace[(string) $text] = $class::freshText($source['data'] ?? []);
            }
        }

        return $replace === [] ? $content : strtr($content, $replace);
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
