<?php

declare(strict_types=1);

namespace App\Core\Modules\Console;

use App\Core\Modules\Actions\DisableModule;
use App\Core\Modules\Exceptions\ModuleException;
use Illuminate\Console\Command;

final class ModuleDisableCommand extends Command
{
    /** @var string */
    protected $signature = 'module:disable {name : The module name, e.g. Blog}';

    /** @var string */
    protected $description = 'Disable a module (its tables and data are kept)';

    public function handle(DisableModule $disableModule): int
    {
        $name = (string) $this->argument('name');

        try {
            $disableModule->handle($name);
        } catch (ModuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('Module "%s" is disabled.', $name));

        return self::SUCCESS;
    }
}
