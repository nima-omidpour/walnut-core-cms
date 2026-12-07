<?php

declare(strict_types=1);

namespace App\Core\Themes;

/**
 * One setting a theme declares in theme.json "settings" (task 3.8, ADR 0016):
 *
 *     "accent_color": { "type": "color", "label": "رنگ اصلی", "default": "#0f766e",
 *                       "css": "--accent", "scheme": "light" },
 *     "header_style": { "type": "select", "default": "inline",
 *                       "options": { "inline": "کنار هم", "centered": "وسط‌چین" } },
 *     "footer_text":  { "type": "text", "default": "" },
 *     "sticky":       { "type": "boolean", "default": false }
 *
 * A colour with `css` is printed as that CSS variable (for the light or dark colour scheme, or
 * both when `scheme` is left out). Every other value is read by the theme's templates through
 * `$theme->setting('key')`. Values are checked against the declaration before they are stored
 * and again when they are read, so only safe values reach the page.
 */
final readonly class ThemeSetting
{
    public const TYPES = ['color', 'select', 'text', 'boolean'];

    public const MAX_SETTINGS = 50;

    public const MAX_TEXT = 300;

    private const KEY_PATTERN = '/^[a-z][a-z0-9_]{0,49}$/';

    private const OPTION_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,49}$/';

    private const VARIABLE_PATTERN = '/^--[a-z][a-z0-9-]{0,49}$/';

    private const COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/';

    /**
     * @param  array<string, string>  $options  value => label, for a select
     * @param  'light'|'dark'|null  $scheme  null: both colour schemes
     */
    public function __construct(
        public string $key,
        public string $type,
        public string $label,
        public string|bool $default,
        public array $options = [],
        public ?string $cssVariable = null,
        public ?string $scheme = null,
    ) {}

    /** Whether a value may be stored for, or shown as, this setting. */
    public function accepts(mixed $value): bool
    {
        return match ($this->type) {
            'color' => is_string($value) && preg_match(self::COLOR_PATTERN, $value) === 1,
            'select' => is_string($value) && array_key_exists($value, $this->options),
            'text' => is_string($value) && mb_strlen($value) <= self::MAX_TEXT,
            'boolean' => is_bool($value),
            default => false,
        };
    }

    /**
     * Reads one declaration, adding what is wrong with it to $errors.
     *
     * @param  list<string>  $errors
     */
    public static function parse(string $key, mixed $definition, array &$errors): ?self
    {
        $fail = static function (string $problem) use ($key, &$errors): null {
            $errors[] = sprintf('setting "%s" %s', $key, $problem);

            return null;
        };

        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            return $fail('must be lower-case letters, digits and underscores');
        }

        if (! is_array($definition) || array_is_list($definition)) {
            return $fail('must be an object');
        }

        $type = $definition['type'] ?? null;
        if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
            return $fail('needs a "type": '.implode(', ', self::TYPES));
        }

        $label = $definition['label'] ?? $key;
        if (! is_string($label) || trim($label) === '' || mb_strlen($label) > 100) {
            return $fail('has a "label" that is not text of at most 100 characters');
        }

        $options = [];
        if ($type === 'select') {
            $raw = $definition['options'] ?? null;
            if (! is_array($raw) || $raw === [] || array_is_list($raw)) {
                return $fail('needs "options", an object of value => label');
            }
            foreach ($raw as $value => $text) {
                if (preg_match(self::OPTION_PATTERN, (string) $value) !== 1 || ! is_string($text) || trim($text) === '' || mb_strlen($text) > 100) {
                    return $fail('has an invalid option');
                }
                $options[(string) $value] = $text;
            }
        }

        $variable = $definition['css'] ?? null;
        $scheme = $definition['scheme'] ?? null;
        if ($variable !== null && ($type !== 'color' || ! is_string($variable) || preg_match(self::VARIABLE_PATTERN, $variable) !== 1)) {
            return $fail('has a "css" that is not a CSS variable name such as --accent on a colour');
        }
        if ($scheme !== null && ($variable === null || ! in_array($scheme, ['light', 'dark'], true))) {
            return $fail('has a "scheme" that is not "light" or "dark" next to "css"');
        }

        $default = $definition['default'] ?? null;
        if (! is_string($default) && ! is_bool($default)) {
            return $fail('needs a "default"');
        }

        $setting = new self(
            key: $key,
            type: $type,
            label: $label,
            default: $default,
            options: $options,
            cssVariable: is_string($variable) ? $variable : null,
            scheme: $scheme === 'light' || $scheme === 'dark' ? $scheme : null,
        );

        return $setting->accepts($default) ? $setting : $fail('has a "default" that does not fit its type');
    }
}
