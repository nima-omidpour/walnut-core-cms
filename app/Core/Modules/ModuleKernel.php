<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Modules\Exceptions\DependencyException;
use App\Core\Modules\Exceptions\InvalidManifestException;
use App\Core\Modules\Exceptions\ModuleStateException;
use Closure;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;

/**
 * Loads enabled modules: registers each one's service provider, web routes, migrations and
 * permissions, in dependency order.
 */
final class ModuleKernel
{
    /** @var array<string, ModuleManifest> */
    private array $loaded = [];

    public function __construct(
        private readonly Application $app,
        private readonly ModuleDiscovery $discovery,
        private readonly DependencyResolver $resolver,
        private readonly ModuleStateRepository $state,
        private readonly PermissionRegistry $permissions,
        private readonly HookManager $hooks,
        private readonly LoggerInterface $logger,
    ) {}

    public function modulesPath(): string
    {
        $path = $this->app->make('config')->get('walnut.modules.path');

        return is_string($path) && $path !== '' ? $path : $this->app->path('Modules');
    }

    /** Where a site's own modules live (ADR 0018). */
    public function extensionModulesPath(): string
    {
        $path = $this->app->make('config')->get('walnut.extensions.path');
        $path = is_string($path) && $path !== '' ? $path : $this->app->basePath('extensions');

        return rtrim($path, '/\\').DIRECTORY_SEPARATOR.'modules';
    }

    public function coreVersion(): string
    {
        $version = $this->app->make('config')->get('walnut.version');

        return is_string($version) ? $version : '0.0.0';
    }

    /**
     * The core's modules and the site's extensions. An extension cannot replace a core module.
     *
     * @param  (Closure(InvalidManifestException): void)|null  $onInvalid
     * @return array<string, ModuleManifest>
     *
     * @throws InvalidManifestException when $onInvalid is null and a manifest is invalid
     */
    public function discover(?Closure $onInvalid = null): array
    {
        $core = $this->discovery->discover($this->modulesPath(), $onInvalid);
        $extensions = $this->discovery->discover($this->extensionModulesPath(), $onInvalid);

        foreach (array_keys(array_intersect_key($extensions, $core)) as $name) {
            $this->logger->warning(sprintf(
                'Extension module "%s" has the same name as a core module; it was skipped. Rename it.',
                $name,
            ));
        }

        $modules = $core + $extensions;
        ksort($modules);

        return $modules;
    }

    /**
     * Loads every enabled module. A module with an invalid manifest, a missing or disabled
     * dependency, a dependency cycle or an incompatible version is logged and skipped, so one
     * broken module cannot take the whole site down.
     */
    public function loadEnabledModules(): void
    {
        $discovered = $this->discover(function (InvalidManifestException $e): void {
            $this->logger->error($e->getMessage().' The module was skipped.');
        });

        $enabled = [];
        foreach ($this->state->enabledNames() as $name) {
            if (isset($discovered[$name])) {
                $enabled[$name] = $discovered[$name];
            } else {
                $this->logger->warning(sprintf(
                    'Module "%s" is enabled but its folder or module.json is missing; it was skipped.',
                    $name,
                ));
            }
        }

        foreach ($this->resolveSkippingBroken($enabled) as $module) {
            try {
                $this->load($module);
            } catch (ModuleStateException|InvalidArgumentException $e) {
                // InvalidArgumentException: the module declared something invalid while it was
                // registered, such as a content type whose name or URL prefix is taken (task 3.2).
                $this->logger->error($e->getMessage().' The module was skipped.');
            }
        }

        $this->hooks->doAction(CoreHooks::MODULES_LOADED, $this->loaded);
    }

    /**
     * Registers one module in the running application. Safe to call more than once.
     *
     * @throws ModuleStateException when the module's provider is not a service provider class
     * @throws InvalidArgumentException when the provider registers something invalid (such as a content type whose name or prefix is taken)
     */
    public function load(ModuleManifest $module): void
    {
        if (isset($this->loaded[$module->name])) {
            return;
        }

        $this->assertLoadable($module);

        $this->permissions->register($module->name, $module->permissions);
        $this->registerMigrations($module);

        if ($module->provider !== null) {
            $this->app->register($module->provider);
        }

        $this->registerRoutes($module);

        $this->loaded[$module->name] = $module;
    }

    /**
     * @throws ModuleStateException
     */
    public function assertLoadable(ModuleManifest $module): void
    {
        if ($module->provider !== null && ! is_subclass_of($module->provider, ServiceProvider::class)) {
            throw ModuleStateException::invalidProvider($module->name, $module->provider);
        }
    }

    public function isLoaded(string $name): bool
    {
        return isset($this->loaded[$name]);
    }

    /**
     * @return array<string, ModuleManifest>
     */
    public function loaded(): array
    {
        return $this->loaded;
    }

    /**
     * Cached routes would hide a newly enabled module's routes (or keep a disabled one's), so
     * enabling or disabling clears the route cache.
     */
    public function forgetRouteCache(): void
    {
        $file = $this->app->getCachedRoutesPath();

        if (is_file($file)) {
            unlink($file);
        }
    }

    /**
     * @param  array<string, ModuleManifest>  $modules
     * @return list<ModuleManifest>
     */
    private function resolveSkippingBroken(array $modules): array
    {
        while (true) {
            try {
                return $this->resolver->resolve($modules, $this->coreVersion());
            } catch (DependencyException $e) {
                $this->logger->error($e->getMessage().' The module was skipped.');
                unset($modules[$e->module]);
            }
        }
    }

    private function registerMigrations(ModuleManifest $module): void
    {
        $directory = $module->path.'/database/migrations';

        if (! is_dir($directory)) {
            return;
        }

        $register = static function (Migrator $migrator) use ($directory): void {
            $migrator->path($directory);
        };

        if ($this->app->resolved('migrator')) {
            $register($this->app->make('migrator'));
        } else {
            $this->app->afterResolving('migrator', $register);
        }
    }

    private function registerRoutes(ModuleManifest $module): void
    {
        $file = $module->path.'/routes/web.php';

        // With `route:cache`, routes come from the cache file, which already includes them.
        if (! is_file($file) || $this->app->routesAreCached()) {
            return;
        }

        $register = function () use ($file): void {
            /** @var Router $router */
            $router = $this->app->make('router');
            $router->middleware('web')->group($file);
            $router->getRoutes()->refreshNameLookups();
            $router->getRoutes()->refreshActionLookups();
        };

        if ($this->app->isBooted()) {
            $register();
        } else {
            $this->app->booted($register);
        }
    }
}
