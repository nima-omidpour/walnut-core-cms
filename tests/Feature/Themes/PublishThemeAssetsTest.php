<?php

declare(strict_types=1);

use App\Core\Themes\Actions\PublishThemeAssets;
use App\Core\Themes\ThemeManifest;
use Illuminate\Support\Facades\File;

beforeEach(fn () => config(['walnut.themes.public_path' => themeFixturesPath().'/public']));
afterEach(fn () => File::deleteDirectory(themeFixturesPath()));

function publishedPath(string $theme, string $path = ''): string
{
    return themeFixturesPath().'/public/'.$theme.($path === '' ? '' : '/'.$path);
}

it('copies the allowed asset types and skips everything else', function (): void {
    $directory = makeTheme('shop', ['name' => 'Shop', 'version' => '1.0.0'], [], [
        'css/theme.css' => 'body{}',
        'fonts/vazirmatn.woff2' => 'font',
        'img/logo.svg' => '<svg/>',
        'shell.php' => '<?php system($_GET["c"]);',
        'notes.phtml' => '<?php',
        '.htaccess' => 'Options +ExecCGI',
    ]);

    $result = app(PublishThemeAssets::class)->handle(ThemeManifest::fromFile($directory.'/theme.json'));

    expect($result['copied'])->toBe(['css/theme.css', 'fonts/vazirmatn.woff2', 'img/logo.svg'])
        ->and($result['skipped'])->toBe(['.htaccess', 'notes.phtml', 'shell.php'])
        ->and(File::get(publishedPath('shop', 'css/theme.css')))->toBe('body{}')
        ->and(File::exists(publishedPath('shop', 'shell.php')))->toBeFalse()
        ->and(File::exists(publishedPath('shop', '.htaccess')))->toBeFalse();
});

it('removes files the theme no longer has', function (): void {
    $directory = makeTheme('shop', ['name' => 'Shop', 'version' => '1.0.0'], [], ['css/old.css' => 'old']);
    $publish = app(PublishThemeAssets::class);
    $publish->handle(ThemeManifest::fromFile($directory.'/theme.json'));
    File::delete($directory.'/assets/css/old.css');
    File::put($directory.'/assets/css/new.css', 'new');

    $publish->handle(ThemeManifest::fromFile($directory.'/theme.json'));

    expect(File::exists(publishedPath('shop', 'css/old.css')))->toBeFalse()
        ->and(File::exists(publishedPath('shop', 'css/new.css')))->toBeTrue();
});

it('does not follow symlinks out of the theme', function (): void {
    $directory = makeTheme('shop', ['name' => 'Shop', 'version' => '1.0.0'], [], ['css/theme.css' => 'ok']);
    File::put(themeFixturesPath().'/secret.css', 'secret');
    if (! @symlink(themeFixturesPath().'/secret.css', $directory.'/assets/css/linked.css')) {
        $this->markTestSkipped('Symlinks are not available here.');
    }

    $result = app(PublishThemeAssets::class)->handle(ThemeManifest::fromFile($directory.'/theme.json'));

    expect($result['copied'])->toBe(['css/theme.css'])
        ->and($result['skipped'])->toContain('css/linked.css')
        ->and(File::exists(publishedPath('shop', 'css/linked.css')))->toBeFalse();
});

it('publishes nothing for a theme without assets', function (): void {
    $directory = makeTheme('bare', ['name' => 'Bare', 'version' => '1.0.0']);

    $result = app(PublishThemeAssets::class)->handle(ThemeManifest::fromFile($directory.'/theme.json'));

    expect($result)->toBe(['copied' => [], 'skipped' => []]);
});

it('publishes the active theme and its parent with theme:publish', function (): void {
    makeTheme('parent', ['name' => 'Parent', 'version' => '1.0.0'], [], ['css/theme.css' => 'p']);
    makeTheme('child', ['name' => 'Child', 'version' => '1.0.0', 'parent' => 'parent'], [], ['css/child.css' => 'c']);
    useThemes('child');

    $this->artisan('theme:publish')
        ->expectsOutput('child: 1 file(s) published.')
        ->expectsOutput('parent: 1 file(s) published.')
        ->assertSuccessful();

    expect(File::exists(publishedPath('child', 'css/child.css')))->toBeTrue()
        ->and(File::exists(publishedPath('parent', 'css/theme.css')))->toBeTrue();
});

it('publishes the shipped default theme', function (): void {
    $this->artisan('theme:publish', ['theme' => 'default'])->assertSuccessful();

    expect(File::exists(publishedPath('default', 'css/theme.css')))->toBeTrue();
});

it('fails for a theme that does not exist', function (): void {
    $this->artisan('theme:publish', ['theme' => 'nowhere'])->assertFailed();
});
