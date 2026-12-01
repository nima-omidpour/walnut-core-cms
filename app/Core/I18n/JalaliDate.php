<?php

declare(strict_types=1);

namespace App\Core\I18n;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use InvalidArgumentException;
use Morilog\Jalali\Jalalian;
use Throwable;

/**
 * Jalali (Persian) calendar helpers. Timestamps are stored and exchanged in UTC; the Jalali
 * calendar and the display timezone (config walnut.display_timezone, Asia/Tehran by default)
 * only matter when a date is shown or when a person types one in.
 */
final class JalaliDate
{
    /**
     * Formats an instant as a Jalali date, e.g. `1404/01/01`. Uses morilog's format letters
     * (Y, m, d, H, i, s, l for the weekday, F for the month name).
     */
    public static function format(
        CarbonInterface|string $instant,
        string $format = 'Y/m/d',
        ?string $timezone = null,
        bool $persianDigits = false,
    ): string {
        $text = Jalalian::fromCarbon(self::local($instant, $timezone))->format($format);

        return $persianDigits ? Digits::toPersian($text) : $text;
    }

    /**
     * Reads a typed Jalali date (Persian or Latin digits) as the UTC instant that date starts
     * at, or has at the given time, in the display timezone.
     *
     * @throws InvalidArgumentException when the text is not a real Jalali date
     */
    public static function parse(string $text, string $format = 'Y/m/d', ?string $timezone = null): CarbonImmutable
    {
        $zone = self::timezone($timezone);
        $padded = self::normalise(trim(Digits::toLatin($text)), $format);

        try {
            $jalalian = Jalalian::fromFormat($format, $padded, new \DateTimeZone($zone));
        } catch (Throwable $e) {
            throw new InvalidArgumentException("\"{$text}\" is not a valid Jalali date.", previous: $e);
        }

        // fromFormat is lenient (month 13 rolls over); only accept what formats back to itself.
        if ($jalalian->format($format) !== $padded) {
            throw new InvalidArgumentException("\"{$text}\" is not a valid Jalali date.");
        }

        return CarbonImmutable::instance($jalalian->toCarbon())->utc();
    }

    /** Whether a Jalali year has 30 days in Esfand (the Iranian official calendar). */
    public static function isLeapYear(int $year): bool
    {
        return Jalalian::fromFormat('Y/m/d', sprintf('%04d/01/01', $year))->isLeapYear();
    }

    /**
     * @return array{int, int, int} year, month, day of a UTC instant on the Jalali calendar
     */
    public static function fromGregorian(CarbonInterface|string $instant, ?string $timezone = null): array
    {
        $jalalian = Jalalian::fromCarbon(self::local($instant, $timezone));

        return [$jalalian->getYear(), $jalalian->getMonth(), $jalalian->getDay()];
    }

    /** The UTC instant at which a Jalali calendar day starts in the display timezone. */
    public static function toGregorian(int $year, int $month, int $day, ?string $timezone = null): CarbonImmutable
    {
        return self::parse(sprintf('%04d/%02d/%02d', $year, $month, $day), 'Y/m/d', $timezone);
    }

    /** morilog only takes a mutable Carbon. Strings without a zone are read as UTC. */
    private static function local(CarbonInterface|string $instant, ?string $timezone): Carbon
    {
        $carbon = $instant instanceof DateTimeInterface
            ? Carbon::instance($instant)
            : Carbon::parse($instant, 'UTC');

        return $carbon->setTimezone(self::timezone($timezone));
    }

    private static function timezone(?string $timezone): string
    {
        return $timezone ?? (string) config('walnut.display_timezone', 'Asia/Tehran');
    }

    /** Pads a typed `1404/1/5` the way the format would print it. */
    private static function normalise(string $text, string $format): string
    {
        if ($format !== 'Y/m/d') {
            return $text;
        }

        if (preg_match('#^(\d{1,4})/(\d{1,2})/(\d{1,2})$#', $text, $parts) !== 1) {
            return $text;
        }

        return sprintf('%04d/%02d/%02d', (int) $parts[1], (int) $parts[2], (int) $parts[3]);
    }
}
