<?php

declare(strict_types=1);

namespace App\Core\Settings;

/**
 * The value types a setting can have. Values are stored as JSON and cast back on read.
 */
enum SettingType: string
{
    case String = 'string';
    case Integer = 'integer';
    case Float = 'float';
    case Boolean = 'boolean';
    case Array = 'array';

    /**
     * Casts a stored or submitted value to this type. null stays null.
     */
    public function cast(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($this) {
            self::String => is_scalar($value) ? (string) $value : '',
            self::Integer => is_numeric($value) ? (int) $value : 0,
            self::Float => is_numeric($value) ? (float) $value : 0.0,
            self::Boolean => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            self::Array => is_array($value) ? $value : [],
        };
    }

    /**
     * The Laravel validation rule that checks a submitted value has this type.
     */
    public function rule(): string
    {
        return match ($this) {
            self::String => 'string',
            self::Integer => 'integer',
            self::Float => 'numeric',
            self::Boolean => 'boolean',
            self::Array => 'array',
        };
    }
}
