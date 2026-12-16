<?php

declare(strict_types=1);

namespace App\Core\I18n;

/**
 * Converts between Latin (0-9), Persian (۰-۹) and Arabic-Indic (٠-٩) digits.
 * The database and the API always hold Latin digits; Persian digits are for display only.
 */
final class Digits
{
    private const PERSIAN = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const ARABIC = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    private const LATIN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /** Latin digits to Persian digits; the decimal and thousands separators follow. */
    public static function toPersian(string|int|float $value): string
    {
        return str_replace(self::LATIN, self::PERSIAN, (string) $value);
    }

    /** Persian digits while the app speaks Persian (for example inside a queued email), else as given. */
    public static function forLocale(string|int|float $value): string
    {
        return app()->getLocale() === 'fa' ? self::toPersian($value) : (string) $value;
    }

    /** Persian and Arabic-Indic digits (and their separators) to Latin ones. */
    public static function toLatin(string $value): string
    {
        return str_replace(
            [...self::PERSIAN, ...self::ARABIC, '٫', '٬', '،'],
            [...self::LATIN, ...self::LATIN, '.', ',', ','],
            $value,
        );
    }
}
