<?php

declare(strict_types=1);

namespace App\Core\Settings;

use App\Core\Settings\Exceptions\SettingsException;

/**
 * The settings groups the core and enabled modules have registered.
 */
final class SettingsRegistry
{
    private const NAME_PATTERN = '/^[a-z][a-z0-9_]*$/';

    /** @var array<string, class-string<SettingsGroup>> */
    private array $groups = [];

    /**
     * @param  class-string<SettingsGroup>  $class
     *
     * @throws SettingsException when the class is not a group, a name is invalid or the group name is taken
     */
    public function register(string $class): void
    {
        if (! is_subclass_of($class, SettingsGroup::class)) {
            throw SettingsException::notAGroup($class);
        }

        $name = $class::name();
        $definitions = $class::definitions();

        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw SettingsException::invalidName($name);
        }

        if ($definitions === []) {
            throw SettingsException::emptyGroup($name);
        }

        foreach (array_keys($definitions) as $key) {
            if (preg_match(self::NAME_PATTERN, (string) $key) !== 1) {
                throw SettingsException::invalidName((string) $key);
            }
        }

        if (isset($this->groups[$name]) && $this->groups[$name] !== $class) {
            throw SettingsException::duplicateGroup($name, $this->groups[$name], $class);
        }

        $this->groups[$name] = $class;
    }

    public function has(string $group): bool
    {
        return isset($this->groups[$group]);
    }

    /**
     * The groups the settings screen and its API work with (internal groups left out).
     *
     * @return list<string> group names, sorted
     */
    public function editable(): array
    {
        return array_keys(array_filter($this->groups(), static fn (string $class): bool => ! $class::internal()));
    }

    /**
     * @return array<string, class-string<SettingsGroup>> group name => class, sorted by name
     */
    public function groups(): array
    {
        $groups = $this->groups;
        ksort($groups);

        return $groups;
    }

    /**
     * @return array<string, SettingDefinition>
     *
     * @throws SettingsException when the group is not registered
     */
    public function definitions(string $group): array
    {
        $class = $this->groups[$group] ?? throw SettingsException::unknownGroup($group);

        return $class::definitions();
    }

    /**
     * @throws SettingsException when the group or key is unknown
     */
    public function definition(string $group, string $key): SettingDefinition
    {
        return $this->definitions($group)[$key] ?? throw SettingsException::unknownKey($group, $key);
    }
}
