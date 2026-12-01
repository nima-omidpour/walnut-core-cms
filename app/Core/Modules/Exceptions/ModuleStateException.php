<?php

declare(strict_types=1);

namespace App\Core\Modules\Exceptions;

/**
 * A module cannot be enabled, disabled or loaded in its current state.
 */
final class ModuleStateException extends ModuleException
{
    public static function notFound(string $module): self
    {
        return new self($module, sprintf('Module "%s" was not found.', $module));
    }

    public static function dependencyNotEnabled(string $module, string $dependency): self
    {
        return new self(
            $module,
            sprintf('Module "%s" depends on "%s". Enable "%s" first.', $module, $dependency, $dependency),
        );
    }

    /**
     * @param  list<string>  $dependents
     */
    public static function requiredBy(string $module, array $dependents): self
    {
        return new self(
            $module,
            sprintf(
                'Module "%s" cannot be disabled because these enabled modules depend on it: %s.',
                $module,
                implode(', ', $dependents),
            ),
        );
    }

    public static function invalidProvider(string $module, string $provider): self
    {
        return new self(
            $module,
            sprintf('Module "%s" names provider "%s", which is not a service provider class.', $module, $provider),
        );
    }
}
