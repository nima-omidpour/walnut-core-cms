<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Modules\Exceptions\DependencyException;
use Composer\Semver\Semver;

/**
 * Orders modules so every module comes after the modules it depends on.
 */
final class DependencyResolver
{
    /**
     * @param  array<string, ModuleManifest>  $modules  the set to load, keyed by module name
     * @return list<ModuleManifest> load order: dependencies before dependents, otherwise alphabetical
     *
     * @throws DependencyException when a dependency is missing from the set, a version or core
     *                             constraint is not met, or the dependencies form a cycle
     */
    public function resolve(array $modules, string $coreVersion): array
    {
        $names = array_keys($modules);
        sort($names);

        foreach ($names as $name) {
            $module = $modules[$name];

            if (! Semver::satisfies($coreVersion, $module->coreConstraint)) {
                throw DependencyException::incompatibleCore($name, $module->coreConstraint, $coreVersion);
            }

            foreach ($module->dependencies as $dependency => $constraint) {
                if (! isset($modules[$dependency])) {
                    throw DependencyException::missing($name, $dependency);
                }

                if (! Semver::satisfies($modules[$dependency]->version, $constraint)) {
                    throw DependencyException::incompatible(
                        $name,
                        $dependency,
                        $constraint,
                        $modules[$dependency]->version,
                    );
                }
            }
        }

        $ordered = [];
        $state = [];

        foreach ($names as $name) {
            $this->visit($name, $modules, $state, $ordered, []);
        }

        return $ordered;
    }

    /**
     * Depth-first visit; a module still "visiting" when reached again closes a cycle.
     *
     * @param  array<string, ModuleManifest>  $modules
     * @param  array<string, 'visiting'|'done'>  $state
     * @param  list<ModuleManifest>  $ordered
     * @param  list<string>  $stack
     */
    private function visit(string $name, array $modules, array &$state, array &$ordered, array $stack): void
    {
        $current = $state[$name] ?? null;

        if ($current === 'done') {
            return;
        }

        if ($current === 'visiting') {
            $start = (int) array_search($name, $stack, true);

            throw DependencyException::circular([...array_slice($stack, $start), $name]);
        }

        $state[$name] = 'visiting';
        $stack[] = $name;

        $dependencies = array_keys($modules[$name]->dependencies);
        sort($dependencies);

        foreach ($dependencies as $dependency) {
            $this->visit($dependency, $modules, $state, $ordered, $stack);
        }

        $state[$name] = 'done';
        $ordered[] = $modules[$name];
    }
}
