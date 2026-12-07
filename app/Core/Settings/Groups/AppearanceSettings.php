<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * The theme chosen in the admin and the values of each theme's own settings (task 3.8). Written
 * only by the appearance actions, which check values against the theme's declarations, so the
 * group is not part of the settings screen or its API.
 */
final class AppearanceSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'appearance';
    }

    public static function internal(): bool
    {
        return true;
    }

    public static function definitions(): array
    {
        return [
            // Folder name of the chosen theme; null follows WALNUT_THEME.
            'theme' => SettingDefinition::string(null, ['nullable', 'max:50']),
            // theme folder => setting key => value.
            'theme_settings' => SettingDefinition::array([]),
        ];
    }
}
