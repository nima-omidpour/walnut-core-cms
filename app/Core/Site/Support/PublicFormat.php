<?php

declare(strict_types=1);

namespace App\Core\Site\Support;

use App\Core\I18n\Digits;
use App\Core\I18n\JalaliDate;
use Carbon\CarbonInterface;

/**
 * Dates and numbers as public pages show them: in Persian, Jalali dates with Persian digits
 * (`۱۴ آذر ۱۴۰۵`); otherwise Gregorian. Always in the display timezone; stored times stay UTC.
 */
final class PublicFormat
{
    public static function date(CarbonInterface $at): string
    {
        if (self::persian()) {
            return JalaliDate::format($at, 'j F Y', persianDigits: true);
        }

        return $at->copy()->setTimezone(self::timezone())->translatedFormat('j F Y');
    }

    /** A month heading for date archives, e.g. `آذر ۱۴۰۵`. */
    public static function month(CarbonInterface $at): string
    {
        if (self::persian()) {
            return JalaliDate::format($at, 'F Y', persianDigits: true);
        }

        return $at->copy()->setTimezone(self::timezone())->translatedFormat('F Y');
    }

    public static function number(int|string $value): string
    {
        return self::persian() ? Digits::toPersian($value) : (string) $value;
    }

    /** Machine-readable time for `<time datetime>`, in UTC. */
    public static function iso(CarbonInterface $at): string
    {
        return $at->copy()->utc()->toIso8601String();
    }

    public static function persian(): bool
    {
        return str_starts_with(app()->getLocale(), 'fa');
    }

    private static function timezone(): string
    {
        return (string) config('walnut.display_timezone', 'UTC');
    }
}
