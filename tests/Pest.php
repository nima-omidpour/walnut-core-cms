<?php

use App\Core\Themes\ThemeManager;
use App\Core\Users\Actions\SeedDefaultRoles;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\File;
use Illuminate\View\Factory;
use Tests\Support\Browser;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * A session-aware test client (see Tests\Support\Browser). Use inside Feature tests.
 */
function browser(): Browser
{
    return new Browser(test());
}

/**
 * Creates Super Admin, Admin, Editor and Author with their default permissions.
 */
function seedRoles(): void
{
    app(SeedDefaultRoles::class)->handle();
}

/**
 * A user holding one of the seeded roles (call seedRoles() first).
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

/**
 * Root folder for throwaway themes in theme tests. Theme test files delete it in afterEach.
 */
function themeFixturesPath(): string
{
    return storage_path('framework/testing/theme-fixtures');
}

/**
 * Writes a theme folder: theme.json (an array, or a raw string to test broken JSON), views
 * (dot name => Blade source) and assets (relative path => content). Returns the folder.
 *
 * @param  array<string, mixed>|string  $manifest
 * @param  array<string, string>  $views
 * @param  array<string, string>  $assets
 */
function makeTheme(string $slug, array|string $manifest, array $views = [], array $assets = [], ?string $root = null): string
{
    $directory = ($root ?? themeFixturesPath().'/themes').'/'.$slug;
    File::ensureDirectoryExists($directory);
    File::put(
        $directory.'/theme.json',
        is_string($manifest) ? $manifest : json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
    );

    foreach ($views as $name => $source) {
        $file = $directory.'/views/'.str_replace('.', '/', $name).'.blade.php';
        File::ensureDirectoryExists(dirname($file));
        File::put($file, $source);
    }

    foreach ($assets as $path => $content) {
        $file = $directory.'/assets/'.$path;
        File::ensureDirectoryExists(dirname($file));
        File::put($file, $content);
    }

    return $directory;
}

/**
 * Points the theme loader at the fixture themes and loads `$active` again.
 *
 * @param  array<string, string>  $coreViews  core fallback views (dot name => Blade source)
 */
function useThemes(string $active, array $coreViews = []): ThemeManager
{
    $core = themeFixturesPath().'/core-views';
    File::ensureDirectoryExists($core);
    foreach ($coreViews as $name => $source) {
        $file = $core.'/'.str_replace('.', '/', $name).'.blade.php';
        File::ensureDirectoryExists(dirname($file));
        File::put($file, $source);
    }

    config([
        'walnut.themes.path' => themeFixturesPath().'/themes',
        'walnut.themes.active' => $active,
        'walnut.themes.core_views' => $core,
    ]);

    $manager = app(ThemeManager::class);
    $manager->boot();

    return $manager;
}

/**
 * Resolves a `theme::` view through the view finder (child theme, theme, core) and renders the
 * file it found.
 */
function renderThemeView(string $name): string
{
    $factory = app(Factory::class);

    return $factory->file($factory->getFinder()->find($name))->render();
}

/**
 * A browser signed in as the user, with the password already confirmed unless told otherwise
 * (changes to users and roles need a recent confirmation).
 */
function signedIn(User $user, bool $confirmed = true): Browser
{
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    if ($confirmed) {
        $browser->json('POST', '/admin/confirm-password', ['password' => UserFactory::PASSWORD])->assertNoContent();
    }

    return $browser;
}
