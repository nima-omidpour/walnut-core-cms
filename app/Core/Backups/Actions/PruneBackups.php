<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use App\Core\Backups\Data\BackupData;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Keeps the newest `walnut.backups.keep` backups (14 by default) and deletes the rest, on the
 * primary disk and the off-site disk. Runs after every successful backup, never before, so a
 * failing backup job cannot delete the only good copies.
 */
final class PruneBackups
{
    public function __construct(private readonly ListBackups $list) {}

    /**
     * @return int how many backups were deleted
     */
    public function handle(): int
    {
        $keep = max(1, (int) config('walnut.backups.keep', 14));
        $old = array_slice($this->list->handle(), $keep);

        $offsite = config('walnut.backups.offsite_disk');

        foreach ($old as $backup) {
            $this->delete((string) config('walnut.backups.disk', 'backups'), $backup);

            if (is_string($offsite) && $offsite !== '') {
                $this->delete($offsite, $backup, CopyBackupOffsite::FOLDER.'/');
            }
        }

        return count($old);
    }

    private function delete(string $disk, BackupData $backup, string $prefix = ''): void
    {
        try {
            Storage::disk($disk)->delete($prefix.$backup->name);
        } catch (Throwable $e) {
            Log::warning('An old backup could not be deleted.', ['disk' => $disk, 'file' => $backup->name, 'error' => $e->getMessage()]);
        }
    }
}
