<?php

use App\Core\Modules\Exceptions\ModuleStateException;
use App\Core\Modules\ModuleKernel;
use App\Core\Modules\ModuleManifest;
use App\Core\Modules\PermissionRegistry;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['walnut.modules.path' => base_path('tests/Fixtures/Modules')]);
});

it('does not load a module that is not enabled, so its routes return 404', function () {
    $kernel = app(ModuleKernel::class);
    $kernel->loadEnabledModules();

    expect($kernel->isLoaded('Blog'))->toBeFalse()
        ->and(app()->bound('fixtures.blog.registered'))->toBeFalse()
        ->and(app(PermissionRegistry::class)->has('blog.view'))->toBeFalse();

    $this->get('/blog-fixture')->assertNotFound();
});

it('registers a loaded module provider, routes, migrations and permissions', function () {
    $kernel = app(ModuleKernel::class);
    $blog = $kernel->discover()['Blog'];

    $kernel->load($blog);

    expect($kernel->isLoaded('Blog'))->toBeTrue()
        ->and(app()->bound('fixtures.blog.registered'))->toBeTrue()
        ->and(app('migrator')->paths())->toContain($blog->path.'/database/migrations')
        ->and(app(PermissionRegistry::class)->byModule())->toBe(['Blog' => ['blog.edit', 'blog.view']])
        ->and(route('fixtures.blog.index', absolute: false))->toBe('/blog-fixture');

    $this->get('/blog-fixture')->assertOk()->assertSeeText('blog fixture ok');
});

it('loads a module only once', function () {
    $kernel = app(ModuleKernel::class);
    $blog = $kernel->discover()['Blog'];

    $kernel->load($blog);
    $kernel->load($blog);

    $matching = array_filter(
        Route::getRoutes()->getRoutes(),
        fn ($route) => $route->uri() === 'blog-fixture',
    );

    expect($matching)->toHaveCount(1);
});

it('refuses a module whose provider is not a service provider', function () {
    $broken = ModuleManifest::fromArray([
        'name' => 'Blog',
        'version' => '1.0.0',
        'requires' => ['core' => '*'],
        'provider' => 'Tests\\Fixtures\\DoesNotExist',
    ], base_path('tests/Fixtures/Modules/Blog'));

    expect(fn () => app(ModuleKernel::class)->load($broken))
        ->toThrow(ModuleStateException::class, 'is not a service provider class');
});
