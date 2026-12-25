<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Backups\Exceptions\BackupFailed;
use App\Core\Backups\Support\BackupPassword;
use App\Core\Backups\Support\BackupStatus;
use App\Core\Forms\Support\Attachments;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Makes one backup (docs/07 "Secrets, backups, logs and personal data", ADR 0011): database dump,
 * media folder and form attachments in an AES-256 encrypted zip, stored on the private `backups` disk, copied off
 * site when `BACKUP_OFFSITE_DISK` is set, then old backups are pruned. Only one runs at a time.
 *
 * Needs `BACKUP_ARCHIVE_PASSWORD` (16+ characters); without it nothing is written, because an
 * unencrypted copy of the users table and every form submission must never exist. The result
 * goes to BackupStatus and the activity log; failures are recorded and thrown.
 */
final class CreateBackup
{
    private const LOCK_SECONDS = 7200;

    public function __construct(
        private readonly DumpDatabase $dump,
        private readonly BuildBackupArchive $archive,
        private readonly CopyBackupOffsite $offsite,
        private readonly PruneBackups $prune,
    ) {}

    /**
     * @return array{file: string, size: int, offsite: string, media_files: int}
     *
     * @throws BackupFailed
     */
    public function handle(?User $actor = null): array
    {
        $lock = Cache::lock('walnut:backup', self::LOCK_SECONDS);
        if (! $lock->get()) {
            throw BackupFailed::alreadyRunning();
        }

        $work = null;

        try {
            $this->sweep();
            $password = BackupPassword::get();

            $work = storage_path('app/private/backup-tmp/'.Str::ulid());
            if (! is_dir($work) && ! mkdir($work, 0700, true) && ! is_dir($work)) {
                throw BackupFailed::failed('preparing a work folder', 'Is storage/app/private writable?');
            }

            $name = 'walnut-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.zip';
            $zipPath = $work.'/'.$name;

            $databaseFile = $this->dump->handle($work);
            $media = $this->archive->handle($zipPath, $password, $databaseFile, $this->mediaRoot(), [
                'app' => 'Walnut CMS',
                'version' => config('walnut.version'),
                'created_at' => now()->utc()->toIso8601String(),
                'database' => config('database.default'),
                'database_file' => basename($databaseFile),
                'php' => PHP_VERSION,
                'note' => 'APP_KEY and .env are not part of this backup. Keep them somewhere else.',
            ], Storage::disk(Attachments::DISK)->path(Attachments::FOLDER));

            $size = (int) filesize($zipPath);
            $this->store($zipPath, $name);
            $offsite = $this->offsite->handle($zipPath, $name);

            BackupStatus::record('ok', $name, $size, $offsite);
            ActivityLog::record(ActivityLog::SYSTEM, 'backup_created', null, $name, ActivityLog::diff([], ['size' => $size, 'offsite' => $offsite]), $actor);

            $this->prune->handle();

            return ['file' => $name, 'size' => $size, 'offsite' => $offsite, 'media_files' => $media];
        } catch (BackupFailed $e) {
            $this->failed($e->getMessage(), $actor);

            throw $e;
        } catch (Throwable $e) {
            // Only the log gets the exception: its text can hold SQL, paths and data, and the
            // backups screen is for people who may not read the logs.
            Log::error('A backup failed.', ['exception' => $e]);
            $failure = BackupFailed::failed('running', 'The details are in the application log (storage/logs).');
            $this->failed($failure->getMessage(), $actor);

            throw $failure;
        } finally {
            if ($work !== null) {
                File::deleteDirectory($work);
            }
            $lock->release();
        }
    }

    /**
     * Deletes work folders of runs that were killed (out of memory, a restarted server): they hold
     * an unencrypted dump. None can belong to a running backup, since the lock is ours.
     */
    private function sweep(): void
    {
        foreach (glob(storage_path('app/private/backup-tmp/*'), GLOB_ONLYDIR) ?: [] as $folder) {
            if (Str::isUlid(basename($folder)) && (int) @filemtime($folder) < time() - self::LOCK_SECONDS) {
                File::deleteDirectory($folder);
            }
        }
    }

    private function store(string $zipPath, string $name): void
    {
        $stream = fopen($zipPath, 'rb');
        if ($stream === false) {
            throw BackupFailed::failed('reading the finished archive');
        }

        try {
            Storage::disk((string) config('walnut.backups.disk', 'backups'))->writeStream($name, $stream);
        } finally {
            fclose($stream);
        }
    }

    /** The media folder when it is on this server; object storage is not copied. */
    private function mediaRoot(): ?string
    {
        $disk = (string) config('walnut.media.disk', 'media');
        $root = config("filesystems.disks.{$disk}.root");

        return config("filesystems.disks.{$disk}.driver") === 'local' && is_string($root) ? $root : null;
    }

    private function failed(string $message, ?User $actor): void
    {
        BackupStatus::record('failed', error: $message);
        ActivityLog::record(ActivityLog::SYSTEM, 'backup_failed', null, mb_strimwidth($message, 0, 200, '…'), [], $actor);
    }
}
