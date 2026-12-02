<?php

declare(strict_types=1);

use App\Core\Themes\Exceptions\InvalidThemeException;
use App\Core\Themes\ThemeManifest;
use Illuminate\Support\Facades\File;

afterEach(fn () => File::deleteDirectory(themeFixturesPath()));

/**
 * @param  array<mixed>  $data
 * @return list<string> the validation errors for a theme.json, or [] when it is valid
 */
function themeManifestErrors(array $data, string $folder = 'sample'): array
{
    try {
        ThemeManifest::fromArray($data, '/themes/'.$folder);

        return [];
    } catch (InvalidThemeException $e) {
        return $e->errors;
    }
}

/**
 * The smallest valid theme.json.
 *
 * @return array<string, string>
 */
function validTheme(): array
{
    return ['name' => 'Sample', 'version' => '1.0.0'];
}

it('reads the shipped default theme', function (): void {
    $theme = ThemeManifest::fromFile(base_path('themes/default/theme.json'));

    expect($theme->slug)->toBe('default')
        ->and($theme->name)->toBe('Walnut Default')
        ->and($theme->version)->toBe('0.1.0')
        ->and($theme->parent)->toBeNull()
        ->and($theme->coreConstraint)->toBe('^0.1')
        ->and($theme->menuLocations)->toBe(['primary' => 'منوی اصلی', 'footer' => 'منوی پایین صفحه']);
});

it('reads every field of a full theme.json', function (): void {
    $theme = ThemeManifest::fromArray([
        'name' => 'Corporate',
        'version' => '2.1.0-beta.1',
        'description' => 'A child theme.',
        'parent' => 'default',
        'requires' => ['core' => '>=0.1 <1.0'],
        'menu_locations' => ['primary' => 'Main', 'social' => 'Social links'],
        'settings' => ['accent' => ['type' => 'color', 'default' => '#0f766e']],
        'supports' => ['blocks' => ['heading', 'gallery', 'heading']],
    ], '/themes/corporate');

    expect($theme->slug)->toBe('corporate')
        ->and($theme->description)->toBe('A child theme.')
        ->and($theme->parent)->toBe('default')
        ->and($theme->coreConstraint)->toBe('>=0.1 <1.0')
        ->and($theme->menuLocations)->toBe(['primary' => 'Main', 'social' => 'Social links'])
        ->and($theme->settings)->toHaveKey('accent')
        ->and($theme->blocks)->toBe(['heading', 'gallery'])
        ->and($theme->viewsPath())->toBe('/themes/corporate'.DIRECTORY_SEPARATOR.'views');
});

it('needs only a name and a version', function (): void {
    expect(themeManifestErrors(validTheme()))->toBe([]);
});

it('rejects an invalid theme.json with a clear reason', function (array $data, string $reason): void {
    expect(implode(' | ', themeManifestErrors($data)))->toContain($reason);
})->with([
    'no name' => [['version' => '1.0.0'], 'missing required field "name"'],
    'blank name' => [['name' => '  ', 'version' => '1.0.0'], 'missing required field "name"'],
    'no version' => [['name' => 'A'], 'missing required field "version"'],
    'loose version' => [['name' => 'A', 'version' => '1.0'], 'not a semantic version'],
    'parent is itself' => [[...validTheme(), 'parent' => 'sample'], 'cannot be its own parent'],
    'bad parent name' => [[...validTheme(), 'parent' => 'Not A Folder'], '"parent" must be the folder name'],
    'bad core constraint' => [[...validTheme(), 'requires' => ['core' => 'whenever']], '"requires.core"'],
    'requires without core' => [[...validTheme(), 'requires' => []], '"requires.core"'],
    'locations as a list' => [[...validTheme(), 'menu_locations' => ['primary']], '"menu_locations" must be an object'],
    'bad location key' => [[...validTheme(), 'menu_locations' => ['Main-Menu' => 'x']], 'menu location "Main-Menu"'],
    'empty location label' => [[...validTheme(), 'menu_locations' => ['primary' => '']], 'needs a label'],
    'settings as a list' => [[...validTheme(), 'settings' => ['a']], '"settings" must be an object'],
    'blocks not a list' => [[...validTheme(), 'supports' => ['blocks' => 'heading']], '"supports.blocks" must be a list'],
    'bad block name' => [[...validTheme(), 'supports' => ['blocks' => ['Bad Block']]], 'invalid block name'],
]);

it('reports every problem at once', function (): void {
    expect(themeManifestErrors(['parent' => 'sample', 'menu_locations' => ['X' => '']]))->toHaveCount(4);
});

it('rejects a folder name that is not a valid theme id', function (): void {
    expect(implode(' ', themeManifestErrors(validTheme(), 'My_Theme')))->toContain('folder name "My_Theme"');
});

it('reports a missing, broken or non-object theme.json', function (?string $contents, string $reason): void {
    $directory = themeFixturesPath().'/themes/broken';
    File::ensureDirectoryExists($directory);
    if ($contents !== null) {
        File::put($directory.'/theme.json', $contents);
    }

    expect(fn () => ThemeManifest::fromFile($directory.'/theme.json'))
        ->toThrow(InvalidThemeException::class, $reason);
})->with([
    'missing' => [null, 'missing or unreadable'],
    'not JSON' => ['{"name": "A",', 'not valid JSON'],
    'a list' => ['["a"]', 'must contain a JSON object'],
]);
