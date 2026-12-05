<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\NotFoundLog;
use App\Core\Redirects\Support\RedirectPath;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;

/**
 * Counts a public GET or HEAD request that answered 404: one row per path (without the query),
 * in a single upsert. PruneNotFoundLog keeps the table small.
 */
final class LogNotFound
{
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
        NotFoundLog::query()->upsert(
            [['path' => $path, 'hits' => 1, 'last_seen_at' => $now]],
            ['path'],
            ['hits' => new Expression('hits + 1'), 'last_seen_at' => $now],
        );
    }
}
