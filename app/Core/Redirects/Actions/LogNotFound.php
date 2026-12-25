<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\NotFoundLog;
use App\Core\Redirects\Support\RedirectPath;
use App\Core\Security\ClientAddress;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;

/**
 * Counts a public GET or HEAD request that answered 404: one row per path (without the query).
 *
 * Bots ask for endless made-up addresses, so new rows are limited: NEW_PER_MINUTE for each client
 * and, for all of them, ROOM_PER_DAY above what the daily PruneNotFoundLog keeps. A path already
 * in the log is always counted.
 */
final class LogNotFound
{
    private const NEW_PER_MINUTE = 10;

    private const ROOM_PER_DAY = 1000;

    public function __construct(private readonly RateLimiter $limiter) {}

    public function handle(Request $request): void
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return;
        }
        $path = RedirectPath::ofRequest($request);
        if ($path === null) {
            return;
        }

        $now = now();
        $seen = NotFoundLog::query()->where('path', $path)->update(['hits' => new Expression('hits + 1'), 'last_seen_at' => $now]);
        if ($seen > 0) {
            return;
        }

        if ($this->limiter->hit('not-found-log:'.ClientAddress::rateKey($request->ip())) > self::NEW_PER_MINUTE
            || NotFoundLog::query()->count() >= PruneNotFoundLog::KEEP + self::ROOM_PER_DAY) {
            return;
        }

        NotFoundLog::query()->upsert(
            [['path' => $path, 'hits' => 1, 'last_seen_at' => $now]],
            ['path'],
            ['hits' => new Expression('hits + 1'), 'last_seen_at' => $now],
        );
    }
}
