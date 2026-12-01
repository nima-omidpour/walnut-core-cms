<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * Site-wide basics. The admin screen for these comes in task 1.14.
 */
final class GeneralSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'general';
    }

    public static function definitions(): array
    {
        return [
            'site_name' => SettingDefinition::string('Walnut', ['required', 'max:100']),
            'tagline' => SettingDefinition::string(null, ['nullable', 'max:200']),
        ];
    }
}
