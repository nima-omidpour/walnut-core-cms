<?php

use App\Core\Modules\Exceptions\InvalidManifestException;
use App\Core\Modules\ModuleManifest;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validManifest(array $overrides = []): array
{
    return array_merge([
        'name' => 'Blog',
        'version' => '1.2.0',
        'requires' => ['core' => '^0.1'],
        'dependencies' => ['Media' => '^1.0'],
        'provider' => 'App\\Modules\\Blog\\BlogServiceProvider',
        'permissions' => ['blog.view', 'blog.edit'],
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $data
 * @return list<string>
 */
function manifestErrors(array $data, string $folder = 'Blog'): array
{
    try {
        ModuleManifest::fromArray($data, '/modules/'.$folder);
    } catch (InvalidManifestException $e) {
        return $e->errors;
    }

    return [];
}

it('parses a valid manifest', function () {
    $manifest = ModuleManifest::fromArray(validManifest(), '/modules/Blog');

    expect($manifest->name)->toBe('Blog')
        ->and($manifest->version)->toBe('1.2.0')
        ->and($manifest->coreConstraint)->toBe('^0.1')
        ->and($manifest->dependencies)->toBe(['Media' => '^1.0'])
        ->and($manifest->provider)->toBe('App\\Modules\\Blog\\BlogServiceProvider')
        ->and($manifest->permissions)->toBe(['blog.view', 'blog.edit'])
        ->and($manifest->path)->toBe('/modules/Blog');
});

it('treats dependencies, provider and permissions as optional', function () {
    $manifest = ModuleManifest::fromArray(
        ['name' => 'Blog', 'version' => '1.0.0', 'requires' => ['core' => '*']],
        '/modules/Blog',
    );

    expect($manifest->dependencies)->toBe([])
        ->and($manifest->provider)->toBeNull()
        ->and($manifest->permissions)->toBe([]);
});

it('rejects a manifest with a missing required field', function (string $field, string $error) {
    $data = validManifest();
    unset($data[$field]);

    expect(manifestErrors($data))->toContain($error);
})->with([
    'name' => ['name', 'missing required field "name"'],
    'version' => ['version', 'missing required field "version"'],
    'requires' => ['requires', 'missing required field "requires.core"'],
]);

it('rejects a version that is not semantic', function (string $version) {
    expect(manifestErrors(validManifest(['version' => $version])))
        ->toContain(sprintf('version "%s" is not a semantic version such as 1.0.0', $version));
})->with(['1.0', 'v1.0.0', 'abc', '01.0.0', '1.0.0.0']);

it('rejects an invalid core constraint', function () {
    expect(manifestErrors(validManifest(['requires' => ['core' => 'not a constraint']])))
        ->toContain('requires.core is not a valid version constraint');
});

it('requires the name to match the folder', function () {
    expect(manifestErrors(validManifest(), 'Shop'))
        ->toContain('name "Blog" must match its folder "Shop"');
});

it('rejects names that are not StudlyCase', function (string $name) {
    expect(manifestErrors(validManifest(['name' => $name]), $name))->not->toBe([]);
})->with(['blog', 'my-blog', 'Blog_Two']);

it('rejects bad dependencies', function (mixed $dependencies, string $error) {
    expect(manifestErrors(validManifest(['dependencies' => $dependencies])))->toContain($error);
})->with([
    'self' => [['Blog' => '^1.0'], 'a module cannot depend on itself'],
    'bad constraint' => [['Media' => 'nope'], 'dependency "Media" has an invalid version constraint'],
    'bad name' => [['media' => '^1.0'], 'dependency name "media" is not a valid module name'],
    'list instead of object' => [['Media'], '"dependencies" must be an object of module name => version constraint'],
]);

it('only allows permissions under the module own prefix', function () {
    expect(manifestErrors(validManifest(['permissions' => ['content.view']])))
        ->toContain('permission "content.view" must start with "blog."');
});

it('rejects malformed and duplicate permissions', function (array $permissions, string $error) {
    expect(manifestErrors(validManifest(['permissions' => $permissions])))->toContain($error);
})->with([
    'no action' => [['blog'], 'permission "blog" must look like "module.action"'],
    'upper case' => [['Blog.View'], 'permission "Blog.View" must look like "module.action"'],
    'duplicate' => [['blog.view', 'blog.view'], 'permission "blog.view" is listed twice'],
]);

it('rejects a provider that is not a class name', function () {
    expect(manifestErrors(validManifest(['provider' => 'not a class!'])))
        ->toContain('"provider" must be a fully qualified class name');
});

it('reports every problem at once', function () {
    $errors = manifestErrors(['name' => 'Blog', 'version' => '1.0']);

    expect($errors)->toHaveCount(2)
        ->toContain('version "1.0" is not a semantic version such as 1.0.0')
        ->toContain('missing required field "requires.core"');
});

it('rejects a module.json that is not valid JSON', function () {
    $directory = sys_get_temp_dir().'/walnut-manifest-'.uniqid().'/Blog';
    mkdir($directory, 0755, true);
    file_put_contents($directory.'/module.json', '{ "name": "Blog", ');

    try {
        expect(fn () => ModuleManifest::fromFile($directory.'/module.json'))
            ->toThrow(InvalidManifestException::class, 'not valid JSON');
    } finally {
        unlink($directory.'/module.json');
        rmdir($directory);
        rmdir(dirname($directory));
    }
});
