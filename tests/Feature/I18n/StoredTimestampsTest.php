<?php

declare(strict_types=1);

use App\Core\I18n\JalaliDate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('stores a typed Jalali date as UTC in the database', function (): void {
    // 1404/01/01 00:00 in Tehran is 20:30 UTC the evening before.
    $instant = JalaliDate::parse('۱۴۰۴/۰۱/۰۱', 'Y/m/d', 'Asia/Tehran');

    $user = User::factory()->create(['last_login_at' => $instant]);

    expect(DB::table('users')->where('id', $user->id)->value('last_login_at'))->toBe('2025-03-20 20:30:00')
        ->and($user->refresh()->last_login_at?->utc()->toDateTimeString())->toBe('2025-03-20 20:30:00');
});

it('shows a stored UTC timestamp as the Jalali day in Tehran', function (): void {
    $user = User::factory()->create(['last_login_at' => '2025-03-20 20:30:00']);

    $stored = $user->refresh()->last_login_at;
    expect($stored)->not->toBeNull();

    $shown = JalaliDate::format($stored ?? now(), 'Y/m/d H:i', persianDigits: true);

    expect($shown)->toBe('۱۴۰۴/۰۱/۰۱ ۰۰:۰۰');
});
