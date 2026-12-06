<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * Site-wide search engine defaults (task 1.16): the home page description, the image used when
 * a page has none to share, and whether the site speaks for an organization or a person (the
 * Organization or Person structured data on the home page). Name, logo, contact details and
 * social profiles come from the general settings.
 */
final class SeoSettings extends SettingsGroup
{
    public const ORGANIZATION = 'organization';

    public const PERSON = 'person';

    public static function name(): string
    {
        return 'seo';
    }

    public static function definitions(): array
    {
        return [
            'home_description' => SettingDefinition::string(null, ['nullable', 'max:300'], false, 'textarea'),
            'default_og_image_id' => SettingDefinition::integer(null, ['nullable', 'integer', 'exists:media,id'], 'media'),
            'robots_txt' => SettingDefinition::string(null, ['nullable', 'string', 'max:5000'], false, 'code'),
            'entity_type' => SettingDefinition::string(self::ORGANIZATION, ['required', 'in:'.self::ORGANIZATION.','.self::PERSON])
                ->withOptions(fn (): array => [
                    ['value' => self::ORGANIZATION, 'label' => __('An organization or business')],
                    ['value' => self::PERSON, 'label' => __('A person')],
                ]),
        ];
    }
}
