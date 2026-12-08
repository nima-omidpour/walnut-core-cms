<?php

declare(strict_types=1);

namespace App\Core\Forms\Settings;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/** How long what visitors send is kept (docs/07: personal data has a retention period). */
final class FormsSettings extends SettingsGroup
{
    public const DEFAULT_RETENTION_DAYS = 180;

    public static function name(): string
    {
        return 'forms';
    }

    public static function definitions(): array
    {
        return [
            'retention_days' => SettingDefinition::integer(self::DEFAULT_RETENTION_DAYS, ['required', 'min:1', 'max:3650'], 'number'),
        ];
    }
}
