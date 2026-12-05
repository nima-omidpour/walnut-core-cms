<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * Header and footer script injection (docs/07). Raw code by design, so it is Admin-only
 * (`settings.scripts`), needs password confirmation and every change is logged with its values.
 */
final class ScriptsSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'scripts';
    }

    public static function definitions(): array
    {
        return [
            'header_script' => SettingDefinition::string(null, ['nullable', 'string', 'max:100000'], false, 'code'),
            'footer_script' => SettingDefinition::string(null, ['nullable', 'string', 'max:100000'], false, 'code'),
        ];
    }
}
