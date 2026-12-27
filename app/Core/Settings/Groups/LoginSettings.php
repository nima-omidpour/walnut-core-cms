<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * The look of the admin's sign-in pages (task 4.7). Everything is optional: without it they show
 * the general settings' logo, site name and tagline in the admin's own colours. Visible to anyone
 * who opens the page, signed in or not.
 */
final class LoginSettings extends SettingsGroup
{
    public const ROUNDED = 'rounded';

    public const SHARP = 'sharp';

    public static function name(): string
    {
        return 'login';
    }

    public static function definitions(): array
    {
        $media = ['nullable', 'integer', 'exists:media,id'];

        return [
            'logo_media_id' => SettingDefinition::integer(null, $media, 'media'),
            'background_media_id' => SettingDefinition::integer(null, $media, 'media'),
            'title' => SettingDefinition::string(null, ['nullable', 'max:80']),
            'text' => SettingDefinition::string(null, ['nullable', 'max:300'], false, 'textarea'),
            'accent_color' => SettingDefinition::string(null, ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], false, 'color'),
            'corners' => SettingDefinition::string(self::ROUNDED, ['required', 'in:'.self::ROUNDED.','.self::SHARP])
                ->withOptions(fn (): array => [
                    ['value' => self::ROUNDED, 'label' => __('Rounded')],
                    ['value' => self::SHARP, 'label' => __('Sharp')],
                ]),
            'always_dark' => SettingDefinition::boolean(false),
        ];
    }
}
