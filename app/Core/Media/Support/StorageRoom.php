<?php

declare(strict_types=1);

namespace App\Core\Media\Support;

use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaUpload;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Whether there is room for another file. A full disk stops the whole site (sessions, caches and
 * the database), so uploads stop earlier: at `walnut.media.max_storage_mb` for the library, at
 * `max_daily_mb` for one person in 24 hours, and when the server itself is nearly full. 0 turns a
 * limit off.
 */
final class StorageRoom
{
    /**
     * @param  bool  $countOpen  also count chunked uploads that are still being sent
     *
     * @throws ValidationException
     */
    public function assertForMedia(User $user, int $bytes, string $field, bool $countOpen = false): void
    {
        $total = self::bytes('walnut.media.max_storage_mb');
        $daily = self::bytes('walnut.media.max_daily_mb');
        $since = now()->subDay();

        $open = fn (?User $of): int => $countOpen
            ? (int) MediaUpload::query()
                ->when($of !== null, fn ($query) => $query->where('user_id', $of?->id))
                ->where('created_at', '>=', now()->subHours(MediaUpload::ttlHours()))->sum('size')
            : 0;

        if ($total > 0 && (int) Media::query()->sum('size') + $open(null) + $bytes > $total) {
            throw ValidationException::withMessages([$field => __('The media library is full. Delete files you no longer need, or ask the site manager to raise its limit.')]);
        }
        if ($daily > 0 && (int) Media::query()->where('uploaded_by', $user->id)->where('created_at', '>=', $since)->sum('size') + $open($user) + $bytes > $daily) {
            throw ValidationException::withMessages([$field => __('You have reached the upload limit for one day. Please try again tomorrow.')]);
        }
        if (! self::diskHasRoom($bytes)) {
            throw ValidationException::withMessages([$field => __('The server has almost no free space left, so files cannot be uploaded.')]);
        }
    }

    /**
     * Whether the server keeps `walnut.media.min_free_mb` free after this file. On shared hosting
     * this is the whole server's disk, not the account's quota, so it is only the last safeguard.
     */
    public static function diskHasRoom(int $bytes): bool
    {
        $floor = self::bytes('walnut.media.min_free_mb');
        $free = $floor > 0 && function_exists('disk_free_space') ? @disk_free_space(storage_path()) : false;

        return $free === false || $free - $bytes >= $floor;
    }

    private static function bytes(string $key): int
    {
        return max(0, (int) config($key, 0)) * 1024 * 1024;
    }
}
