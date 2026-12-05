<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * Site-wide basics, contact details and social profiles (docs/05, task 1.14). Logo and favicon
 * hold a media library id; the admin picks them from the library.
 */
final class GeneralSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'general';
    }

    public static function definitions(): array
    {
        $link = ['nullable', 'string', 'max:2048', 'url:http,https'];

        return [
            'site_name' => SettingDefinition::string('Walnut', ['required', 'max:100']),
            'tagline' => SettingDefinition::string(null, ['nullable', 'max:200']),
            'logo_media_id' => SettingDefinition::integer(null, ['nullable', 'integer', 'exists:media,id'], 'media'),
            'favicon_media_id' => SettingDefinition::integer(null, ['nullable', 'integer', 'exists:media,id'], 'media'),
            'contact_email' => SettingDefinition::string(null, ['nullable', 'email', 'max:190'], false, 'email'),
            'contact_phone' => SettingDefinition::string(null, ['nullable', 'max:50'], false, 'tel'),
            'contact_address' => SettingDefinition::string(null, ['nullable', 'max:500'], false, 'textarea'),
            'social_instagram' => SettingDefinition::string(null, $link, false, 'url'),
            'social_telegram' => SettingDefinition::string(null, $link, false, 'url'),
            'social_linkedin' => SettingDefinition::string(null, $link, false, 'url'),
            'social_x' => SettingDefinition::string(null, $link, false, 'url'),
            'social_youtube' => SettingDefinition::string(null, $link, false, 'url'),
        ];
    }
}
