<?php

declare(strict_types=1);

use App\Core\Themes\ThemeManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;

afterEach(fn () => File::deleteDirectory(themeFixturesPath()));

/** A working fallback theme called "default" in the fixtures folder. */
function workingDefault(): void
{
    makeTheme('default', ['name' => 'Default', 'version' => '1.0.0', 'menu_locations' => ['primary' => 'Main']], [
        'home' => 'default-home',
    ]);
}

/**
 * Loads the theme with a fresh loader, so its log calls reach the returned spy.
 *
 * @return array{0: ThemeManager, 1: MockInterface}
 */
function loadSpied(string $active): array
{
    $log = Log::spy();
    app()->forgetInstance(ThemeManager::class);

    return [useThemes($active, ['home' => 'core-home']), $log];
}

it('falls back to the default theme when the active theme is broken', function (string $slug, array|string|null $manifest, string $reason): void {
    workingDefault();
    if ($manifest !== null) {
        makeTheme($slug, $manifest, ['home' => 'broken-home']);
    }

    [$manager, $log] = loadSpied($slug);

    expect($manager->active()?->slug)->toBe('default')
        ->and(renderThemeView('theme::home'))->toBe('default-home')
        ->and(implode(' ', $manager->problems()))->toContain($reason);
    $log->shouldHaveReceived('warning')->once();
})->with([
    'missing folder' => ['gone', null, 'theme folder not found'],
    'invalid JSON' => ['broken', '{"name":', 'not valid JSON'],
    'invalid manifest' => ['broken', ['name' => 'Broken'], 'missing required field "version"'],
    'needs a newer core' => ['future', ['name' => 'Future', 'version' => '1.0.0', 'requires' => ['core' => '^9.0']], 'requires core ^9.0'],
    'missing parent' => ['orphan', ['name' => 'Orphan', 'version' => '1.0.0', 'parent' => 'nowhere'], 'parent theme "nowhere" is not usable'],
    'not a folder name' => ['../etc', null, 'not a valid theme folder name'],
]);

it('refuses a parent that is itself a child theme', function (): void {
    workingDefault();
    makeTheme('base', ['name' => 'Base', 'version' => '1.0.0']);
    makeTheme('middle', ['name' => 'Middle', 'version' => '1.0.0', 'parent' => 'base']);
    makeTheme('leaf', ['name' => 'Leaf', 'version' => '1.0.0', 'parent' => 'middle']);

    [$manager, $log] = loadSpied('leaf');

    expect($manager->active()?->slug)->toBe('default')
        ->and(implode(' ', $manager->problems()))->toContain('itself a child theme');
});

it('falls back when the parent of a child theme is broken', function (): void {
    workingDefault();
    makeTheme('bad-parent', '{oops');
    makeTheme('kid', ['name' => 'Kid', 'version' => '1.0.0', 'parent' => 'bad-parent'], ['home' => 'kid-home']);

    [$manager, $log] = loadSpied('kid');

    expect($manager->active()?->slug)->toBe('default')
        ->and(renderThemeView('theme::home'))->toBe('default-home');
});

it('uses only the core views when the fallback theme is broken too', function (): void {
    makeTheme('default', '{"broken"');

    [$manager, $log] = loadSpied('missing');

    expect($manager->active())->toBeNull()
        ->and($manager->chain())->toBe([])
        ->and($manager->viewPaths())->toBe([themeFixturesPath().'/core-views'])
        ->and(renderThemeView('theme::home'))->toBe('core-home')
        ->and($manager->problems())->toHaveCount(2);
    $log->shouldHaveReceived('warning')->twice();
    $log->shouldHaveReceived('error')->once();
});

it('records no problems when the active theme is fine', function (): void {
    workingDefault();

    [$manager, $log] = loadSpied('default');

    expect($manager->problems())->toBe([]);
    $log->shouldNotHaveReceived('warning');
});

it('keeps the public site up with a broken active theme', function (): void {
    config(['walnut.themes.active' => 'does-not-exist']);
    app(ThemeManager::class)->boot();

    $this->get('/')->assertOk()->assertSee('site-header', false);
});

it('keeps the public site up with only the core views', function (): void {
    config([
        'walnut.themes.path' => themeFixturesPath().'/empty',
        'walnut.themes.active' => 'default',
    ]);
    app(ThemeManager::class)->boot();

    $this->get('/')->assertOk()->assertSee('<h1>', false)->assertDontSee('site-header', false);
});
