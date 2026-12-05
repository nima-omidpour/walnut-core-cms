<?php

declare(strict_types=1);

namespace App\Core\Media\Support;

/**
 * Size limits for uploads, from config and from what this PHP accepts in one request.
 */
final class UploadLimits
{
    /** Smallest chunk worth sending, even on a host with tiny limits. */
    private const MIN_CHUNK = 256 * 1024;

    /** Room left in post_max_size for the other form fields of a chunk request. */
    private const POST_OVERHEAD = 64 * 1024;

    /** The largest file, chunked or not, in bytes (walnut.media.max_upload_mb). */
    public static function maxFileBytes(): int
    {
        return max(1, (int) config('walnut.media.max_upload_mb', 64)) * 1024 * 1024;
    }

    /** The largest file one plain request can carry on this host, in bytes. */
    public static function maxRequestFileBytes(): int
    {
        return min(
            self::maxFileBytes(),
            self::iniBytes('upload_max_filesize'),
            max(1, self::iniBytes('post_max_size') - self::POST_OVERHEAD),
        );
    }

    /** The chunk size the client must use, in bytes: the configured size, kept within the host's limits. */
    public static function chunkBytes(): int
    {
        $configured = max(1, (int) config('walnut.media.chunk_size_kb', 2048)) * 1024;

        return max(self::MIN_CHUNK, min($configured, self::maxRequestFileBytes()));
    }

    /** An ini size such as "2M" or "512K" in bytes; 0 or unset means no limit. */
    public static function iniBytes(string $key): int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
