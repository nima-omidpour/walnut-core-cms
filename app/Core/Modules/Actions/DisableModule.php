<?php

declare(strict_types=1);

namespace App\Core\Modules\Actions;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Modules\Exceptions\ModuleStateException;
use App\Core\Modules\ModuleKernel;
use App\Core\Modules\ModuleStateRepository;

/**
 * Disables a module. It stops loading from the next request; its tables and data are kept.
 */
final class DisableModule
{
    public function __construct(
        private readonly ModuleKernel $kernel,
        private readonly ModuleStateRepository $state,
        private readonly HookManager $hooks,
    ) {}

    /**
     * @throws ModuleStateException when the module does not exist or enabled modules depend on it
     */
    public function handle(string $name): void
    {
        $discovered = $this->kernel->discover(static function (): void {
            // Broken manifests of other modules are irrelevant here.
        });
        $enabledNames = $this->state->enabledNames();

        if (! in_array($name, $enabledNames, true)) {
            if (! isset($discovered[$name]) && $this->state->find($name) === null) {
                throw ModuleStateException::notFound($name);
            }

            return; // already disabled
        }

        $dependents = [];
        foreach ($enabledNames as $other) {
            if ($other !== $name && isset($discovered[$other]->dependencies[$name])) {
                $dependents[] = $other;
            }
        }

        if ($dependents !== []) {
            throw ModuleStateException::requiredBy($name, $dependents);
        }

        $this->state->markDisabled($name);
        $this->kernel->forgetRouteCache();
        $this->hooks->doAction(CoreHooks::MODULE_DISABLED, $name);
    }
}
