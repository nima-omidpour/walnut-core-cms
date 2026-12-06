<?php

declare(strict_types=1);

namespace App\Core\Backups\Console;

use App\Core\Backups\Actions\CreateBackup;
use App\Core\Backups\Exceptions\BackupFailed;
use Illuminate\Console\Command;

/** `php artisan walnut:backup`: a backup right now, for SSH users and cron lines without a queue. */
final class BackupCommand extends Command
{
    protected $signature = 'walnut:backup';

    protected $description = 'Back up the database and media into an encrypted zip (docs/07)';

    public function handle(CreateBackup $create): int
    {
        try {
            $result = $create->handle();
        } catch (BackupFailed $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Backup %s written (%s MB, %d media files). Off-site copy: %s.',
            $result['file'],
            number_format($result['size'] / 1_048_576, 1),
            $result['media_files'],
            $result['offsite'],
        ));

        return self::SUCCESS;
    }
}
