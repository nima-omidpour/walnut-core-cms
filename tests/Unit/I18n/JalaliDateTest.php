<?php

declare(strict_types=1);

use App\Core\I18n\Digits;
use App\Core\I18n\JalaliDate;
use Carbon\CarbonImmutable;
use Tests\TestCase;

// These run against the Laravel app because the display timezone comes from config.
uses(TestCase::class);

it('converts known Gregorian dates to Jalali', function (string $gregorian, string $jalali): void {
    expect(JalaliDate::format($gregorian.' 12:00:00', 'Y/m/d', 'UTC'))->toBe($jalali);
})->with([
    'Nowruz 1403' => ['2024-03-20', '1403/01/01'],
    'last day of leap 1403' => ['2025-03-20', '1403/12/30'],
    'Nowruz 1404' => ['2025-03-21', '1404/01/01'],
    'last day of 1404' => ['2026-03-20', '1404/12/29'],
    'Nowruz 1405' => ['2026-03-21', '1405/01/01'],
    'last day of leap 1399' => ['2021-03-20', '1399/12/30'],
    'Nowruz 1400' => ['2021-03-21', '1400/01/01'],
    'last day of 1401' => ['2023-03-20', '1401/12/29'],
    'mid year' => ['2025-09-23', '1404/07/01'],
    'Yalda' => ['2025-12-21', '1404/09/30'],
]);

it('converts known Jalali dates back to the Gregorian day', function (string $jalali, string $gregorian): void {
    expect(JalaliDate::parse($jalali, 'Y/m/d', 'UTC')->toDateString())->toBe($gregorian);
})->with([
    ['1403/01/01', '2024-03-20'],
    ['1403/12/30', '2025-03-20'],
    ['1404/01/01', '2025-03-21'],
    ['1404/12/29', '2026-03-20'],
    ['1399/12/30', '2021-03-20'],
]);

it('round-trips every day across several years, including leap days', function (): void {
    $day = CarbonImmutable::parse('2019-03-01', 'UTC');
    $end = CarbonImmutable::parse('2027-04-01', 'UTC');

    while ($day < $end) {
        [$y, $m, $d] = JalaliDate::fromGregorian($day, 'UTC');
        expect(JalaliDate::toGregorian($y, $m, $d, 'UTC')->toDateString())->toBe($day->toDateString());
        $day = $day->addDay();
    }
});

it('knows the leap years of the Iranian calendar', function (): void {
    foreach ([1399, 1403, 1408] as $leap) {
        expect(JalaliDate::isLeapYear($leap))->toBeTrue("{$leap} should be leap");
    }
    foreach ([1400, 1401, 1402, 1404, 1405] as $common) {
        expect(JalaliDate::isLeapYear($common))->toBeFalse("{$common} should not be leap");
    }
});

it('accepts 1403/12/30 but rejects 1404/12/30, which does not exist', function (): void {
    expect(fn () => JalaliDate::parse('1403/12/30', 'Y/m/d', 'UTC'))->not->toThrow(InvalidArgumentException::class);
    expect(fn () => JalaliDate::parse('1404/12/30', 'Y/m/d', 'UTC'))->toThrow(InvalidArgumentException::class);
});

it('rejects impossible and malformed dates', function (string $text): void {
    expect(fn () => JalaliDate::parse($text, 'Y/m/d', 'UTC'))->toThrow(InvalidArgumentException::class);
})->with(['1404/13/01', '1404/00/10', '1404/07/31', '1404/02/32', 'سلام', '', '1404-01-01']);

it('handles the Nowruz boundary in the display timezone', function (): void {
    // Iran has been on a fixed UTC+03:30 since 2022: Nowruz 1404 starts at 20:30 UTC the day before.
    $lastSecond = CarbonImmutable::parse('2025-03-20 20:29:59', 'UTC');
    $firstSecond = CarbonImmutable::parse('2025-03-20 20:30:00', 'UTC');

    expect(JalaliDate::format($lastSecond, 'Y/m/d H:i:s', 'Asia/Tehran'))->toBe('1403/12/30 23:59:59')
        ->and(JalaliDate::format($firstSecond, 'Y/m/d H:i:s', 'Asia/Tehran'))->toBe('1404/01/01 00:00:00');
});

it('uses the configured display timezone by default', function (): void {
    config()->set('walnut.display_timezone', 'Asia/Tehran');
    $instant = CarbonImmutable::parse('2025-03-20 21:00:00', 'UTC');

    expect(JalaliDate::format($instant))->toBe('1404/01/01');

    config()->set('walnut.display_timezone', 'UTC');
    expect(JalaliDate::format($instant))->toBe('1403/12/30');
});

it('returns UTC instants from typed dates', function (): void {
    $start = JalaliDate::parse('1404/01/01', 'Y/m/d', 'Asia/Tehran');

    expect($start->timezoneName)->toBe('UTC')
        ->and($start->format('Y-m-d H:i:s'))->toBe('2025-03-20 20:30:00');
});

it('reads Persian and Arabic-Indic digits and unpadded parts', function (): void {
    expect(JalaliDate::parse('۱۴۰۴/۰۱/۰۱', 'Y/m/d', 'UTC')->toDateString())->toBe('2025-03-21')
        ->and(JalaliDate::parse('١٤٠٤/١/١', 'Y/m/d', 'UTC')->toDateString())->toBe('2025-03-21');
});

it('shows Persian digits when asked', function (): void {
    expect(JalaliDate::format('2025-03-21 12:00:00', 'Y/m/d', 'UTC', persianDigits: true))->toBe('۱۴۰۴/۰۱/۰۱');
});

it('converts digits both ways', function (): void {
    expect(Digits::toPersian('1404/05/12 - 0912'))->toBe('۱۴۰۴/۰۵/۱۲ - ۰۹۱۲')
        ->and(Digits::toPersian(1234567))->toBe('۱۲۳۴۵۶۷')
        ->and(Digits::toLatin('۱۴۰۴/۰۵/۱۲'))->toBe('1404/05/12')
        ->and(Digits::toLatin('٠٩١٢'))->toBe('0912')
        ->and(Digits::toLatin('۱٬۲۳۴٫۵'))->toBe('1,234.5')
        ->and(Digits::toLatin('abc 12'))->toBe('abc 12');
});

it('keeps the app on UTC whatever the display timezone is', function (): void {
    expect(config('app.timezone'))->toBe('UTC')
        ->and(now()->getTimezone()->getName())->toBe('UTC')
        ->and(config('walnut.display_timezone'))->toBe('Asia/Tehran');
});
