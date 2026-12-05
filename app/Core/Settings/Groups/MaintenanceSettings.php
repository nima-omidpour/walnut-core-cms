<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * Maintenance mode (task 1.14). The public site shows the message while it is on; the admin
 * keeps working. Enforced by the public site routes from task 1.15.
 */
final class MaintenanceSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'maintenance';
    }

    public static function definitions(): array
    {
        return [
            'mode' => SettingDefinition::boolean(false),
            'message' => SettingDefinition::string(null, ['nullable', 'string', 'max:500'], false, 'textarea'),
        ];
    }
}
