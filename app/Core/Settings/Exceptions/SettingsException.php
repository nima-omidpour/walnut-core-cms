<?php

declare(strict_types=1);

namespace App\Core\Settings\Exceptions;

use InvalidArgumentException;

/**
 * A settings group or key is unknown, or a group is registered incorrectly.
 */
final class SettingsException extends InvalidArgumentException
{
    public static function unknownGroup(string $group): self
    {
        return new self(sprintf('Unknown settings group "%s".', $group));
    }

    public static function unknownKey(string $group, string $key): self
    {
        return new self(sprintf('Unknown setting "%s.%s".', $group, $key));
    }

    public static function invalidName(string $name): self
    {
        return new self(sprintf('"%s" is not a valid name; use lower-case letters, digits and underscores.', $name));
    }

    public static function notAGroup(string $class): self
    {
        return new self(sprintf('"%s" is not a settings group class.', $class));
    }

    public static function duplicateGroup(string $group, string $existing, string $class): self
    {
        return new self(sprintf(
            'Settings group "%s" is already registered by %s; %s cannot register it again.',
            $group,
            $existing,
            $class,
        ));
    }

    public static function emptyGroup(string $group): self
    {
        return new self(sprintf('Settings group "%s" does not define any settings.', $group));
    }
}
