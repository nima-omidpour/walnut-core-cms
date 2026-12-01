<?php

declare(strict_types=1);

namespace App\Core\Users\Console;

use App\Core\Users\Actions\SyncPermissions;
use Illuminate\Console\Command;

final class SyncPermissionsCommand extends Command
{
    /** @var string */
    protected $signature = 'permissions:sync';

    /** @var string */
    protected $description = 'Copy permissions declared by the core and enabled modules into the database and give them to Super Admin';

    public function handle(SyncPermissions $syncPermissions): int
    {
        $names = $syncPermissions->handle();

        $this->components->info(sprintf('%d permissions are in sync.', count($names)));

        return self::SUCCESS;
    }
}
