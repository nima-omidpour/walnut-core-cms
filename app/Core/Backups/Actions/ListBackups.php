<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use App\Core\Backups\Data\BackupData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/** The backup files on the primary disk, newest first. */
final class ListBackups
{
    /** `walnut-20260101-000000-1a2b3c4d.zip`: the only names this feature writes, reads or serves. */
    public const NAME_PATTERN = '/^walnut-\d{8}-\d{6}-[a-f0-9]{8}\.zip$/';

    /**
     * @return list<BackupData>
     */
    public function handle(): array
    {
        $disk = Storage::disk((string) config('walnut.backups.disk', 'backups'));
        $backups = [];

        foreach ($disk->files() as $path) {
            $name = basename($path);
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                continue;
            }

            $backups[] = new BackupData(
                name: $name,
                size: (int) $disk->size($path),
                created_at: CarbonImmutable::createFromTimestampUTC((int) $disk->lastModified($path))->toIso8601String(),
            );
        }

        // Names start with the UTC date and time, so sorting them sorts by age.
        usort($backups, fn (BackupData $a, BackupData $b): int => strcmp($b->name, $a->name));

        return $backups;
    }

    /**
     * The backup file names in a folder of any disk, newest first.
     *
     * @return list<string>
     */
    public static function names(Filesystem $disk, string $folder = ''): array
    {
        $names = array_values(array_filter(array_map(basename(...), $disk->files($folder)), self::isBackupName(...)));
        rsort($names);

        return $names;
    }

    public static function isBackupName(string $name): bool
    {
        return preg_match(self::NAME_PATTERN, $name) === 1;
    }
}
