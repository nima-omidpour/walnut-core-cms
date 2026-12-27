<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\I18n\Locale;
use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;
use Closure;

/**
 * The optional translation service (ADR 0021): any service that speaks the OpenAI chat format.
 * Off, and without an address, until the owner sets it up. The key is a secret (docs/07).
 */
final class TranslationSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'translation';
    }

    public static function definitions(): array
    {
        $definitions = [
            'enabled' => SettingDefinition::boolean(false),
            'base_url' => SettingDefinition::string(null, ['nullable', 'max:200', self::address()], false, 'url'),
            'api_key' => SettingDefinition::string(null, ['nullable', 'max:500', 'regex:/^[\x21-\x7E]*$/'], true),
            'model' => SettingDefinition::string(null, ['nullable', 'max:150', 'regex:/^[A-Za-z0-9._:\/@-]+$/']),
            'instructions' => SettingDefinition::string(null, ['nullable', 'max:1000'], false, 'textarea'),
        ];
        foreach (Locale::additional() as $locale) {
            $definitions['glossary_'.$locale->value] = SettingDefinition::string(null, ['nullable', 'max:5000'], false, 'textarea');
        }

        return $definitions;
    }

    /** https on the usual port, without a user name, query or fragment (SafeFetcher checks the host). */
    private static function address(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $parts = is_string($value) ? parse_url($value) : false;
            if (! is_array($parts)
                || strtolower($parts['scheme'] ?? '') !== 'https'
                || ! isset($parts['host'])
                || ($parts['port'] ?? 443) !== 443
                || array_intersect_key($parts, ['user' => 1, 'pass' => 1, 'query' => 1, 'fragment' => 1]) !== []) {
                $fail(__('Enter the full address of the service, starting with https://.'));
            }
        };
    }
}
