<?php

declare(strict_types=1);

namespace App\Core\Backups\Support;

use Illuminate\Support\Facades\Cache;

/**
 * The result of the last backup run, for the backups screen and the dashboard's site health
 * card. A backup older than two days counts as stale: the daily job has not been running.
 */
final class BackupStatus
{
    public const CACHE_KEY = 'walnut:backup:last';

    public const STALE_HOURS = 48;

    /**
     * @param  'ok'|'failed'  $status
     * @param  'none'|'ok'|'failed'|null  $offsite
     */
    public static function record(string $status, ?string $file = null, ?int $size = null, ?string $offsite = null, ?string $error = null): void
    {
        Cache::forever(self::CACHE_KEY, [
            'status' => $status,
            'at' => now()->getTimestamp(),
            'file' => $file,
            'size' => $size,
            'offsite' => $offsite,
            'error' => $error,
        ]);
    }

    /**
     * @return array{status: string, at: int, file: string|null, size: int|null, offsite: string|null, error: string|null}|null
     */
    public static function last(): ?array
    {
        $value = Cache::get(self::CACHE_KEY);

        if (! is_array($value) || ! is_string($value['status'] ?? null) || ! is_int($value['at'] ?? null)) {
            return null;
        }

        return [
            'status' => $value['status'],
            'at' => $value['at'],
            'file' => is_string($value['file'] ?? null) ? $value['file'] : null,
            'size' => is_int($value['size'] ?? null) ? $value['size'] : null,
            'offsite' => is_string($value['offsite'] ?? null) ? $value['offsite'] : null,
            'error' => is_string($value['error'] ?? null) ? $value['error'] : null,
        ];
    }

    /** Configured, and the last run succeeded less than two days ago. */
    public static function isHealthy(): bool
    {
        $last = self::last();

        return BackupPassword::configured()
            && $last !== null
            && $last['status'] === 'ok'
            && $last['at'] >= now()->subHours(self::STALE_HOURS)->getTimestamp();
    }
}
