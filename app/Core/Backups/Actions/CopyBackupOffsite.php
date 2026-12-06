<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Copies a finished backup to the off-site disk named by `BACKUP_OFFSITE_DISK`, an S3-compatible
 * disk of a domestic provider or an SFTP server configured in config/filesystems.php (docs/07).
 * A backup on the same server is lost with the server. The copy is encrypted already; a failed
 * copy is reported on the backups screen but does not undo the backup.
 */
final class CopyBackupOffsite
{
    /** The folder on the off-site disk. */
    public const FOLDER = 'walnut-backups';

    /**
     * @return 'none'|'ok'|'failed'
     */
    public function handle(string $localPath, string $name): string
    {
        $disk = config('walnut.backups.offsite_disk');

        if (! is_string($disk) || $disk === '') {
            return 'none';
        }

        $stream = null;

        try {
            $stream = fopen($localPath, 'rb');
            if ($stream === false) {
                return 'failed';
            }

            Storage::disk($disk)->writeStream(self::FOLDER.'/'.$name, $stream);

            return 'ok';
        } catch (Throwable $e) {
            Log::error('The off-site copy of a backup failed.', ['disk' => $disk, 'file' => $name, 'error' => $e->getMessage()]);

            return 'failed';
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
