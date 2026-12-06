<?php

declare(strict_types=1);

namespace App\Core\Installer\Console;

use App\Core\Installer\Installation;
use Illuminate\Console\Command;

/**
 * Marks a site that was set up by hand (development, or a server installed over SSH) as
 * installed, so /install answers 404 and pages are no longer sent to the installer.
 */
final class LockInstallerCommand extends Command
{
    protected $signature = 'installer:lock';

    protected $description = 'Mark this site as installed and switch off the web installer';

    public function handle(Installation $installation): int
    {
        if ($installation->isInstalled()) {
            $this->info('The web installer is already locked.');

            return self::SUCCESS;
        }

        $installation->lock();
        $this->info('The web installer is locked.');

        return self::SUCCESS;
    }
}
