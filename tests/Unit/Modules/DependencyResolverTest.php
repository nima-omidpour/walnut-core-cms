<?php

use App\Core\Modules\DependencyResolver;
use App\Core\Modules\Exceptions\DependencyException;
use App\Core\Modules\ModuleManifest;

/**
 * @param  array<string, string>  $dependencies
 */
function fakeModule(string $name, array $dependencies = [], string $version = '1.0.0', string $core = '^0.1'): ModuleManifest
{
    return new ModuleManifest($name, $version, $core, $dependencies, null, [], '/modules/'.$name);
}

/**
 * @param  list<ModuleManifest>  $modules
 * @return list<string>
 */
function resolveOrder(array $modules, string $coreVersion = '0.1.0'): array
{
    $keyed = [];
    foreach ($modules as $module) {
        $keyed[$module->name] = $module;
    }

    return array_map(
        fn (ModuleManifest $module): string => $module->name,
        (new DependencyResolver)->resolve($keyed, $coreVersion),
    );
}

function resolveError(callable $resolve): DependencyException
{
    try {
        $resolve();
    } catch (DependencyException $e) {
        return $e;
    }

    throw new RuntimeException('Expected a DependencyException.');
}

it('puts dependencies before the modules that need them', function () {
    $order = resolveOrder([
        fakeModule('Shop', ['Catalog' => '^1.0', 'Media' => '^1.0']),
        fakeModule('Catalog', ['Media' => '^1.0']),
        fakeModule('Media'),
    ]);

    expect($order)->toBe(['Media', 'Catalog', 'Shop']);
});

it('orders independent modules alphabetically', function () {
    expect(resolveOrder([fakeModule('Seo'), fakeModule('Forms'), fakeModule('Media')]))
        ->toBe(['Forms', 'Media', 'Seo']);
});

it('returns an empty list for no modules', function () {
    expect(resolveOrder([]))->toBe([]);
});

it('fails when a dependency is missing', function () {
    $error = resolveError(fn () => resolveOrder([fakeModule('Shop', ['Catalog' => '^1.0'])]));

    expect($error->reason)->toBe(DependencyException::MISSING)
        ->and($error->module)->toBe('Shop')
        ->and($error->getMessage())->toContain('"Catalog", which is not installed');
});

it('fails on a circular dependency', function () {
    $error = resolveError(fn () => resolveOrder([
        fakeModule('Alpha', ['Beta' => '*']),
        fakeModule('Beta', ['Gamma' => '*']),
        fakeModule('Gamma', ['Alpha' => '*']),
    ]));

    expect($error->reason)->toBe(DependencyException::CIRCULAR)
        ->and($error->getMessage())->toContain('Alpha -> Beta -> Gamma -> Alpha');
});

it('fails when a dependency version does not match', function () {
    $error = resolveError(fn () => resolveOrder([
        fakeModule('Shop', ['Catalog' => '^2.0']),
        fakeModule('Catalog', [], '1.4.0'),
    ]));

    expect($error->reason)->toBe(DependencyException::INCOMPATIBLE)
        ->and($error->getMessage())->toContain('requires "Catalog" ^2.0, but version 1.4.0 is installed');
});

it('fails when the core version does not match', function () {
    $error = resolveError(fn () => resolveOrder([fakeModule('Shop', [], '1.0.0', '^1.0')], '0.1.0'));

    expect($error->reason)->toBe(DependencyException::INCOMPATIBLE_CORE)
        ->and($error->module)->toBe('Shop');
});
