<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Installer\Installation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use PDOException;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads and writes which modules are enabled (the `modules` table).
 */
final class ModuleStateRepository
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly Installation $installation,
    ) {}

    /**
     * Names of enabled modules.
     *
     * Returns an empty list when the table does not exist yet (fresh install, installer) or the
     * database is unreachable, so the site can still boot to show the installer or an error page.
     *
     * @return list<string>
     */
    public function enabledNames(): array
    {
        try {
            /** @var list<string> $names */
            $names = InstalledModule::query()
                ->where('enabled', true)
                ->orderBy('name')
                ->pluck('name')
                ->map(fn (mixed $name): string => (string) $name)
                ->values()
                ->all();

            return $names;
        } catch (QueryException|PDOException $e) {
            // Before install there is no database yet, or no modules table: nothing to report.
            // A warning on every page would bury the installer's real errors in the log.
            if ($this->installation->isInstalled() && ! $this->tableIsMissing()) {
                $this->logger->warning('Could not read enabled modules; no modules were loaded.', [
                    'exception' => $e->getMessage(),
                ]);
            }

            return [];
        }
    }

    public function find(string $name): ?InstalledModule
    {
        return InstalledModule::query()->where('name', $name)->first();
    }

    /**
     * @return array<string, InstalledModule> keyed by module name
     */
    public function all(): array
    {
        try {
            return InstalledModule::query()->orderBy('name')->get()->keyBy('name')->all();
        } catch (QueryException|PDOException) {
            return [];
        }
    }

    public function markEnabled(ModuleManifest $module): InstalledModule
    {
        $record = InstalledModule::query()->firstOrNew(['name' => $module->name]);
        $record->version = $module->version;
        $record->enabled = true;
        $record->installed_at ??= now();
        $record->save();

        return $record;
    }

    public function markDisabled(string $name): void
    {
        InstalledModule::query()->where('name', $name)->update(['enabled' => false]);
    }

    private function tableIsMissing(): bool
    {
        try {
            return ! Schema::hasTable('modules');
        } catch (Throwable) {
            return false; // the connection itself failed
        }
    }
}
