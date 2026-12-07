<?php

declare(strict_types=1);

namespace App\Core\Settings;

/**
 * Base class for a typed group of settings, for example "general" or "seo".
 *
 * A module declares a group by extending this class and registering it in its service provider:
 *
 *     $this->app->make(SettingsRegistry::class)->register(BlogSettings::class);
 *
 * The group name and the keys are lower-case snake_case. Modules should prefix their group
 * name with the module name so it cannot clash with the core or other modules.
 */
abstract class SettingsGroup
{
    /**
     * The group name, e.g. "general".
     */
    abstract public static function name(): string;

    /**
     * True for a group that has its own screen and actions: the settings API neither lists nor
     * saves it.
     */
    public static function internal(): bool
    {
        return false;
    }

    /**
     * The settings in this group, keyed by setting key.
     *
     * @return array<string, SettingDefinition>
     */
    abstract public static function definitions(): array;
}
