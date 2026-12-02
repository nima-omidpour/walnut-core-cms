<?php

declare(strict_types=1);

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\Facades\Hook;
use App\Core\Themes\MenuLocationRegistry;
use App\Core\Themes\ThemeManager;
use App\Core\Themes\ThemeView;
use Illuminate\Support\Facades\File;

afterEach(fn () => File::deleteDirectory(themeFixturesPath()));

/** A parent theme, a child of it, and core views, each defining some of the same views. */
function familyOfThemes(): ThemeManager
{
    makeTheme('parent', [
        'name' => 'Parent',
        'version' => '1.0.0',
        'menu_locations' => ['primary' => 'Main menu', 'footer' => 'Footer'],
    ], [
        'home' => 'parent-home',
        'about' => 'parent-about',
    ], [
        'css/theme.css' => 'parent css',
        'css/only-parent.css' => 'parent only',
    ]);

    makeTheme('child', [
        'name' => 'Child',
        'version' => '1.2.0',
        'parent' => 'parent',
        'menu_locations' => ['primary' => 'Top menu', 'sidebar' => 'Sidebar'],
    ], [
        'home' => 'child-home',
    ], [
        'css/theme.css' => 'child css',
    ]);

    return useThemes('child', [
        'home' => 'core-home',
        'about' => 'core-about',
        'contact' => 'core-contact',
    ]);
}

it('resolves views child theme first, then the parent theme, then core', function (): void {
    familyOfThemes();

    expect(renderThemeView('theme::home'))->toBe('child-home')
        ->and(renderThemeView('theme::about'))->toBe('parent-about')
        ->and(renderThemeView('theme::contact'))->toBe('core-contact');
});

it('registers the view folders in that order', function (): void {
    $manager = familyOfThemes();
    $root = themeFixturesPath();

    expect($manager->viewPaths())->toBe([
        $root.'/themes/child'.DIRECTORY_SEPARATOR.'views',
        $root.'/themes/parent'.DIRECTORY_SEPARATOR.'views',
        $root.'/core-views',
    ])
        ->and($manager->active()?->slug)->toBe('child')
        ->and(array_map(fn ($theme) => $theme->slug, $manager->chain()))->toBe(['child', 'parent']);
});

it('uses the parent theme, then core, when the parent is active', function (): void {
    familyOfThemes();
    useThemes('parent');

    expect(renderThemeView('theme::home'))->toBe('parent-home')
        ->and(renderThemeView('theme::contact'))->toBe('core-contact');
});

it('renders the shipped default theme through the theme namespace', function (): void {
    config(['walnut.themes.active' => 'default']);
    app(ThemeManager::class)->boot();

    expect(app(ThemeManager::class)->viewPaths()[0])->toBe(base_path('themes/default').DIRECTORY_SEPARATOR.'views');
});

it('registers the default theme menu locations', function (): void {
    config(['walnut.themes.active' => 'default']);
    app(ThemeManager::class)->boot();

    expect(app(MenuLocationRegistry::class)->all())->toBe([
        'primary' => 'منوی اصلی',
        'footer' => 'منوی پایین صفحه',
    ]);
});

it('lets a child theme add menu locations and relabel inherited ones', function (): void {
    familyOfThemes();
    $locations = app(MenuLocationRegistry::class);

    expect($locations->all())->toBe(['primary' => 'Top menu', 'footer' => 'Footer', 'sidebar' => 'Sidebar'])
        ->and($locations->has('footer'))->toBeTrue()
        ->and($locations->label('sidebar'))->toBe('Sidebar')
        ->and($locations->has('mega'))->toBeFalse();
});

it('takes menu links from the theme.menu_items filter and drops unsafe ones', function (): void {
    familyOfThemes();
    Hook::filter(CoreHooks::THEME_MENU_ITEMS, fn (array $items, string $location): array => $location === 'primary' ? [
        ['label' => 'خانه', 'url' => '/'],
        ['label' => 'Docs', 'url' => 'https://example.test/docs'],
        ['label' => 'Mail', 'url' => 'mailto:hi@example.test'],
        ['label' => 'Evil', 'url' => 'javascript:alert(1)'],
        ['label' => 'Data', 'url' => 'data:text/html,hi'],
        ['label' => '', 'url' => '/empty'],
        'not an item',
    ] : $items);

    $menu = app(ThemeView::class)->menu('primary');

    expect($menu)->toBe([
        ['label' => 'خانه', 'url' => '/'],
        ['label' => 'Docs', 'url' => 'https://example.test/docs'],
        ['label' => 'Mail', 'url' => 'mailto:hi@example.test'],
    ])
        ->and(app(ThemeView::class)->menu('footer'))->toBe([]);
});

it('does not ask for links for a location the theme does not have', function (): void {
    familyOfThemes();
    $asked = [];
    Hook::filter(CoreHooks::THEME_MENU_ITEMS, function (array $items, string $location) use (&$asked): array {
        $asked[] = $location;

        return [['label' => 'x', 'url' => '/x']];
    });

    expect(app(ThemeView::class)->menu('mega'))->toBe([])
        ->and($asked)->toBe([]);
});

it('finds assets in the child theme first, then the parent, with the version for cache busting', function (): void {
    $manager = familyOfThemes();

    expect($manager->assetUrl('css/theme.css'))->toBe(asset('themes/child/css/theme.css').'?v=1.2.0')
        ->and($manager->assetUrl('css/only-parent.css'))->toBe(asset('themes/parent/css/only-parent.css').'?v=1.0.0')
        ->and($manager->assetUrl('css/missing.css'))->toBeNull();
});

it('refuses asset paths that could leave the assets folder', function (string $path): void {
    $manager = familyOfThemes();

    expect($manager->assetUrl($path))->toBeNull();
})->with(['../theme.json', 'css/../../theme.json', '/etc/passwd', 'css\\theme.css', 'css/theme', '']);
