<?php

declare(strict_types=1);

namespace App\Core\Modules\Console;

use App\Core\Modules\Exceptions\InvalidManifestException;
use App\Core\Modules\ModuleKernel;
use App\Core\Modules\ModuleStateRepository;
use Illuminate\Console\Command;

final class ModuleListCommand extends Command
{
    /** @var string */
    protected $signature = 'module:list';

    /** @var string */
    protected $description = 'List discovered modules and whether they are enabled';

    public function handle(ModuleKernel $kernel, ModuleStateRepository $state): int
    {
        $invalid = [];
        $modules = $kernel->discover(function (InvalidManifestException $e) use (&$invalid): void {
            $invalid[] = $e;
        });
        $records = $state->all();

        $rows = [];
        foreach ($modules as $name => $module) {
            $record = $records[$name] ?? null;
            $rows[] = [
                $name,
                $module->version,
                $record !== null && $record->enabled ? 'yes' : 'no',
                $kernel->isLoaded($name) ? 'yes' : 'no',
                $record?->installed_at?->toDateTimeString() ?? '-',
                $module->dependencies === [] ? '-' : implode(', ', array_keys($module->dependencies)),
            ];
        }

        if ($rows === []) {
            $this->components->info(sprintf('No modules found in %s.', $kernel->modulesPath()));
        } else {
            $this->table(['Module', 'Version', 'Enabled', 'Loaded', 'Installed at', 'Depends on'], $rows);
        }

        foreach ($invalid as $e) {
            $this->components->error($e->getMessage());
        }

        return $invalid === [] ? self::SUCCESS : self::FAILURE;
    }
}
