<?php

declare(strict_types=1);

namespace App\Core\Modules\Actions;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Modules\DependencyResolver;
use App\Core\Modules\Exceptions\DependencyException;
use App\Core\Modules\Exceptions\InvalidManifestException;
use App\Core\Modules\Exceptions\ModuleException;
use App\Core\Modules\Exceptions\ModuleStateException;
use App\Core\Modules\InstalledModule;
use App\Core\Modules\ModuleKernel;
use App\Core\Modules\ModuleStateRepository;

/**
 * Enables a discovered module and loads it into the running application.
 *
 * Its dependencies must already be enabled. Its migrations are registered but not run; run
 * `php artisan migrate` afterwards.
 */
final class EnableModule
{
    public function __construct(
        private readonly ModuleKernel $kernel,
        private readonly ModuleStateRepository $state,
        private readonly DependencyResolver $resolver,
        private readonly HookManager $hooks,
    ) {}

    /**
     * @throws ModuleException
     */
    public function handle(string $name): InstalledModule
    {
        // Other modules' broken manifests must not block this one; this module's must.
        $discovered = $this->kernel->discover(function (InvalidManifestException $e) use ($name): void {
            if ($e->module === $name) {
                throw $e;
            }
        });

        $module = $discovered[$name] ?? throw ModuleStateException::notFound($name);
        $enabledNames = $this->state->enabledNames();

        foreach (array_keys($module->dependencies) as $dependency) {
            if (! isset($discovered[$dependency])) {
                throw DependencyException::missing($name, $dependency);
            }

            if (! in_array($dependency, $enabledNames, true)) {
                throw ModuleStateException::dependencyNotEnabled($name, $dependency);
            }
        }

        // Check versions, the core requirement and cycles across everything that will be enabled.
        $this->resolver->resolve(
            array_intersect_key($discovered, array_flip([...$enabledNames, $name])),
            $this->kernel->coreVersion(),
        );
        $this->kernel->assertLoadable($module);

        $record = $this->state->markEnabled($module);
        $this->kernel->load($module);
        $this->kernel->forgetRouteCache();
        $this->hooks->doAction(CoreHooks::MODULE_ENABLED, $module);

        return $record;
    }
}
