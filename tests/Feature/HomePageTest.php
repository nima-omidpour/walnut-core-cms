<?php

declare(strict_types=1);

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\Facades\Hook;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Themes\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->setLocale('fa');
    config(['walnut.themes.active' => 'default']);
    app(ThemeManager::class)->boot();
});

it('renders the home page with the default theme', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="fa" dir="rtl">', false)
        ->assertSee('<title>Walnut</title>', false)
        ->assertSee('class="site-header"', false)
        ->assertSee('class="site-footer"', false)
        ->assertSee('پرش به محتوا')
        ->assertSee('سایت شما آماده است.');
});

it('sends no JavaScript', function (): void {
    $this->get('/')->assertOk()->assertDontSee('<script', false);
});

it('links the theme stylesheet with its version', function (): void {
    $this->get('/')->assertSee(asset('themes/default/css/theme.css').'?v=0.1.0', false);
});

it('shows the site name and tagline from the settings, escaped', function (): void {
    app(SettingsManager::class)->update(GeneralSettings::name(), [
        'site_name' => 'شرکت نمونه',
        'tagline' => '<script>alert(1)</script> بهترین‌ها',
    ]);

    $this->get('/')
        ->assertSee('<title>شرکت نمونه</title>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; بهترین‌ها', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows the current Jalali year in Persian digits in the footer', function (): void {
    $this->travelTo(now()->setDate(2025, 6, 1));

    $this->get('/')->assertSee('© ۱۴۰۴ Walnut');
});

it('writes left-to-right with a Gregorian year in English', function (): void {
    app()->setLocale('en');
    $this->travelTo(now()->setDate(2025, 6, 1));

    $this->get('/')
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertSee('Skip to content')
        ->assertSee('© 2025 Walnut');
});

it('shows menu links that modules provide for the primary location', function (): void {
    Hook::filter(CoreHooks::THEME_MENU_ITEMS, fn (array $items, string $location): array => $location === 'primary'
        ? [['label' => 'درباره ما', 'url' => '/about'], ['label' => 'بد', 'url' => 'javascript:alert(1)']]
        : $items);

    $this->get('/')
        ->assertSee('<a href="/about">درباره ما</a>', false)
        ->assertSee('aria-label="منوی اصلی"', false)
        ->assertDontSee('javascript:', false);
});

it('leaves out the menu when no links are given', function (): void {
    $this->get('/')->assertDontSee('<nav', false);
});
