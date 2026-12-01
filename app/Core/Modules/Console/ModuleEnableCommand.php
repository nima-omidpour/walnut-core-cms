<?php

declare(strict_types=1);

namespace App\Core\Modules\Console;

use App\Core\Modules\Actions\EnableModule;
use App\Core\Modules\Exceptions\ModuleException;
use Illuminate\Console\Command;

final class ModuleEnableCommand extends Command
{
    /** @var string */
    protected $signature = 'module:enable {name : The module name, e.g. Blog}';

    /** @var string */
    protected $description = 'Enable a module (its dependencies must be enabled first)';

    public function handle(EnableModule $enableModule): int
    {
        $name = (string) $this->argument('name');

        try {
            $record = $enableModule->handle($name);
        } catch (ModuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('Module "%s" %s is enabled.', $record->name, $record->version));
        $this->components->info('Run "php artisan migrate" to create its tables.');

        return self::SUCCESS;
    }
}
