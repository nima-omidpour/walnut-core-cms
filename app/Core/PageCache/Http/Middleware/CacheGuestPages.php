<?php

declare(strict_types=1);

namespace App\Core\PageCache\Http\Middleware;

use App\Core\PageCache\PageCache;
use App\Core\PageCache\PageCacheTags;
use App\Core\Site\Support\PageNumber;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Cookie\CookieJar;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The guest page cache (task 1.19, docs/07), on cacheable public routes (not search, not
 * previews). Signed-in users always bypass it. Anyone else is served a fresh stored page.
 *
 * A page is stored only when all of these hold: a GET from a visitor without a session (so it
 * holds nothing personal and no CSRF token), status 200, HTML, no cookie set or queued, no
 * `no-store`, at most PageCache::MAX_BYTES, no CSRF token field in the HTML, and one address per
 * page: a `?page=` the page did not read, or another spelling of its slug, is answered but not
 * stored, so a visitor cannot fill the disk with copies.
 * `X-Page-Cache` says HIT, MISS or BYPASS.
 */
final class CacheGuestPages
{
    public function __construct(
        private readonly PageCache $cache,
        private readonly PageCacheTags $tags,
        private readonly AuthFactory $auth,
        private readonly CookieJar $cookies,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cache->enabled() || ! $request->isMethodCacheable() || $this->signedIn($request)) {
            return $this->mark($next($request), 'BYPASS');
        }

        $key = $this->cache->key($request);
        if ($key === null) {
            return $this->mark($next($request), 'BYPASS');
        }

        $page = $this->cache->get($key);
        if ($page !== null) {
            return $this->mark($page, 'HIT');
        }

        $renderedAt = $this->cache->start();
        /** @var Response $response */
        $response = $next($request);

        if ($this->storable($request, $response)) {
            $this->cache->put($key, $response, $this->tags->all(), $renderedAt, $this->tags->fresh());
        }

        return $this->mark($response, 'MISS');
    }

    private function signedIn(Request $request): bool
    {
        return $request->hasSession() && $this->auth->guard('web')->check();
    }

    private function storable(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->hasSession() || $response->getStatusCode() !== 200
            || $response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return false;
        }
        if ($response->headers->getCookies() !== [] || $response->headers->has('Set-Cookie') || $this->cookies->getQueuedCookies() !== []) {
            return false;
        }
        if ($response->headers->hasCacheControlDirective('no-store')
            || ! str_starts_with(strtolower((string) $response->headers->get('Content-Type')), 'text/html')) {
            return false;
        }
        if (! $this->tags->storable() || ($request->query->has('page') && ! PageNumber::wasRead($request))) {
            return false;
        }

        $content = $response->getContent();

        return is_string($content) && $content !== '' && strlen($content) <= PageCache::MAX_BYTES
            && ! str_contains($content, 'name="_token"') && ! str_contains($content, 'name="csrf-token"');
    }

    private function mark(Response $response, string $state): Response
    {
        $response->headers->set('X-Page-Cache', $state);

        return $response;
    }
}
