<?php

use App\Core\Modules\Exceptions\InvalidManifestException;
use App\Core\Modules\ModuleDiscovery;

it('discovers every module.json under the path', function () {
    $modules = (new ModuleDiscovery)->discover(dirname(__DIR__, 2).'/Fixtures/Modules');

    expect(array_keys($modules))->toBe(['Blog', 'Comments'])
        ->and($modules['Comments']->dependencies)->toBe(['Blog' => '^1.0']);
});

it('returns nothing for a missing folder', function () {
    expect((new ModuleDiscovery)->discover('/does/not/exist'))->toBe([]);
});

it('reports invalid manifests without stopping discovery', function () {
    $root = sys_get_temp_dir().'/walnut-discovery-'.uniqid();
    mkdir($root.'/Good', 0755, true);
    mkdir($root.'/Broken', 0755, true);
    file_put_contents($root.'/Good/module.json', '{"name":"Good","version":"1.0.0","requires":{"core":"*"}}');
    file_put_contents($root.'/Broken/module.json', '{"name":"Broken"}');

    try {
        $invalid = [];
        $modules = (new ModuleDiscovery)->discover($root, function (InvalidManifestException $e) use (&$invalid) {
            $invalid[] = $e->module;
        });

        expect(array_keys($modules))->toBe(['Good'])
            ->and($invalid)->toBe(['Broken'])
            ->and(fn () => (new ModuleDiscovery)->discover($root))->toThrow(InvalidManifestException::class);
    } finally {
        foreach (['Good', 'Broken'] as $folder) {
            unlink("$root/$folder/module.json");
            rmdir("$root/$folder");
        }
        rmdir($root);
    }
});
