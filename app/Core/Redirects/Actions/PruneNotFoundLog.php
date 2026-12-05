<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\NotFoundLog;

/**
 * Keeps the 404 log small whatever bots ask for: paths not seen for 90 days go, then all but the
 * 5,000 seen most recently. Runs daily (routes/console.php). Returns how many rows went.
 */
final class PruneNotFoundLog
{
    public const KEEP = 5000;

    public const MAX_AGE_DAYS = 90;

    public function handle(): int
    {
        $deleted = NotFoundLog::query()->where('last_seen_at', '<', now()->subDays(self::MAX_AGE_DAYS))->delete();

        $oldestKept = NotFoundLog::query()
            ->orderByDesc('last_seen_at')->orderByDesc('id')
            ->skip(self::KEEP - 1)->first(['id', 'last_seen_at']);
        if ($oldestKept !== null) {
            $deleted += NotFoundLog::query()
                ->where(fn ($query) => $query
                    ->where('last_seen_at', '<', $oldestKept->last_seen_at)
                    ->orWhere(fn ($same) => $same
                        ->where('last_seen_at', $oldestKept->last_seen_at)
                        ->where('id', '<', $oldestKept->id)))
                ->delete();
        }

        return $deleted;
    }
}
