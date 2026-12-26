<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\I18n\Locale;
use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * The site's additional languages (ADR 0020): for each, whether it is on, and the site-wide texts
 * of the general and search engine settings in it. An empty text falls back to the main
 * language's (the home page description to the tagline). Keys start with the language's code.
 */
final class LanguageSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'languages';
    }

    public static function definitions(): array
    {
        $definitions = [];
        foreach (Locale::additional() as $locale) {
            $definitions += [
                $locale->value.'_enabled' => SettingDefinition::boolean(false),
                $locale->value.'_site_name' => SettingDefinition::string(null, ['nullable', 'max:100']),
                $locale->value.'_tagline' => SettingDefinition::string(null, ['nullable', 'max:200']),
                $locale->value.'_contact_address' => SettingDefinition::string(null, ['nullable', 'max:500'], false, 'textarea'),
                $locale->value.'_home_description' => SettingDefinition::string(null, ['nullable', 'max:300'], false, 'textarea'),
            ];
        }

        return $definitions;
    }
}
