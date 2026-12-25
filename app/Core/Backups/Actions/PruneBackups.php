<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Deletes old backups on the primary disk and on the off-site disk, each from its own list, so a
 * file that could not be deleted is tried again next time. Runs after every successful backup,
 * never before, so a failing backup job cannot delete the only good copies.
 *
 * Kept are the first backup of each of the last `walnut.backups.keep` days that have one (14 by
 * default), and the newest EXTRA of the others. Backups started by hand can therefore never push
 * the daily ones out, however many there are.
 */
final class PruneBackups
{
    /** Backups kept besides the daily ones. */
    public const EXTRA = 3;

    /**
     * @return int how many backups were deleted from the primary disk
     */
    public function handle(): int
    {
        $offsite = config('walnut.backups.offsite_disk');
        if (is_string($offsite) && $offsite !== '') {
            $this->prune($offsite, CopyBackupOffsite::FOLDER);
        }

        return $this->prune((string) config('walnut.backups.disk', 'backups'));
    }

    private function prune(string $disk, string $folder = ''): int
    {
        $deleted = 0;

        try {
            $storage = Storage::disk($disk);
            foreach ($this->old(ListBackups::names($storage, $folder)) as $name) {
                // Many disks answer false instead of throwing.
                if ($storage->delete(ltrim($folder.'/'.$name, '/'))) {
                    $deleted++;
                } else {
                    Log::warning('An old backup could not be deleted.', ['disk' => $disk, 'file' => $name]);
                }
            }
        } catch (Throwable $e) {
            Log::warning('Old backups could not be deleted.', ['disk' => $disk, 'error' => $e->getMessage()]);
        }

        return $deleted;
    }

    /**
     * @param  list<string>  $names  newest first
     * @return list<string>
     */
    private function old(array $names): array
    {
        $firstOfDay = [];
        foreach ($names as $name) {
            // walnut-20260101-000000-1a2b3c4d.zip; a later turn is an earlier time of the day.
            $firstOfDay[substr($name, 7, 8)] = $name;
        }

        $daily = array_slice(array_values($firstOfDay), 0, max(1, (int) config('walnut.backups.keep', 14)));
        $others = array_values(array_diff($names, $daily));

        return array_slice($others, self::EXTRA);
    }
}
