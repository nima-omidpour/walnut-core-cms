<?php

declare(strict_types=1);

namespace App\Core\Modules\Exceptions;

/**
 * A module's dependencies or core requirement cannot be satisfied.
 */
final class DependencyException extends ModuleException
{
    public const MISSING = 'missing';

    public const CIRCULAR = 'circular';

    public const INCOMPATIBLE = 'incompatible';

    public const INCOMPATIBLE_CORE = 'incompatible_core';

    private function __construct(string $module, string $message, public readonly string $reason)
    {
        parent::__construct($module, $message);
    }

    public static function missing(string $module, string $dependency): self
    {
        return new self(
            $module,
            sprintf('Module "%s" depends on "%s", which is not installed.', $module, $dependency),
            self::MISSING,
        );
    }

    /**
     * @param  non-empty-list<string>  $cycle  module names, first and last are the same
     */
    public static function circular(array $cycle): self
    {
        return new self(
            $cycle[0],
            sprintf('Circular module dependency: %s.', implode(' -> ', $cycle)),
            self::CIRCULAR,
        );
    }

    public static function incompatible(string $module, string $dependency, string $constraint, string $version): self
    {
        return new self(
            $module,
            sprintf(
                'Module "%s" requires "%s" %s, but version %s is installed.',
                $module,
                $dependency,
                $constraint,
                $version,
            ),
            self::INCOMPATIBLE,
        );
    }

    public static function incompatibleCore(string $module, string $constraint, string $coreVersion): self
    {
        return new self(
            $module,
            sprintf('Module "%s" requires core %s, but core is %s.', $module, $constraint, $coreVersion),
            self::INCOMPATIBLE_CORE,
        );
    }
}
