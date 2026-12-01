<?php

use App\Core\Modules\Actions\DisableModule;
use App\Core\Modules\Actions\EnableModule;
use App\Core\Modules\Exceptions\ModuleStateException;
use App\Core\Modules\InstalledModule;
use App\Core\Modules\ModuleKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['walnut.modules.path' => base_path('tests/Fixtures/Modules')]);
});

/**
 * A kernel that has not loaded anything yet, as on the next request.
 */
function freshKernel(): ModuleKernel
{
    /** @var ModuleKernel $kernel */
    $kernel = app()->build(ModuleKernel::class);
    $kernel->loadEnabledModules();

    return $kernel;
}

it('enables a module: stores its state and loads it straight away', function () {
    $record = app(EnableModule::class)->handle('Blog');

    expect($record->enabled)->toBeTrue()
        ->and($record->version)->toBe('1.2.0')
        ->and($record->installed_at)->not->toBeNull()
        ->and(app(ModuleKernel::class)->isLoaded('Blog'))->toBeTrue();

    $this->get('/blog-fixture')->assertOk();
});

it('loads enabled modules on the next boot and skips disabled ones', function () {
    app(EnableModule::class)->handle('Blog');
    expect(freshKernel()->isLoaded('Blog'))->toBeTrue();

    app(DisableModule::class)->handle('Blog');
    expect(freshKernel()->isLoaded('Blog'))->toBeFalse();

    $record = InstalledModule::query()->where('name', 'Blog')->sole();
    expect($record->enabled)->toBeFalse()
        ->and($record->installed_at)->not->toBeNull();
});

it('includes an enabled module migrations in migrate', function () {
    app(EnableModule::class)->handle('Blog');

    $this->artisan('migrate', ['--pretend' => true])
        ->expectsOutputToContain('blog_fixture_posts')
        ->assertSuccessful();
});

it('requires dependencies to be enabled first', function () {
    expect(fn () => app(EnableModule::class)->handle('Comments'))
        ->toThrow(ModuleStateException::class, 'Enable "Blog" first');

    app(EnableModule::class)->handle('Blog');
    app(EnableModule::class)->handle('Comments');

    expect(app(ModuleKernel::class)->isLoaded('Comments'))->toBeTrue();
});

it('will not disable a module that enabled modules depend on', function () {
    app(EnableModule::class)->handle('Blog');
    app(EnableModule::class)->handle('Comments');

    expect(fn () => app(DisableModule::class)->handle('Blog'))
        ->toThrow(ModuleStateException::class, 'these enabled modules depend on it: Comments');

    app(DisableModule::class)->handle('Comments');
    app(DisableModule::class)->handle('Blog');

    expect(InstalledModule::query()->where('enabled', true)->count())->toBe(0);
});

it('skips an enabled module whose dependency is not enabled', function () {
    InstalledModule::query()->create(['name' => 'Comments', 'version' => '0.3.0', 'enabled' => true]);

    expect(freshKernel()->isLoaded('Comments'))->toBeFalse();
});

it('fails for an unknown module', function () {
    expect(fn () => app(EnableModule::class)->handle('Nope'))
        ->toThrow(ModuleStateException::class, 'Module "Nope" was not found.')
        ->and(fn () => app(DisableModule::class)->handle('Nope'))
        ->toThrow(ModuleStateException::class, 'Module "Nope" was not found.');
});

it('manages modules from artisan', function () {
    $this->artisan('module:enable', ['name' => 'Blog'])->assertSuccessful();
    $this->artisan('module:list')->expectsOutputToContain('Blog')->assertSuccessful();
    $this->artisan('module:enable', ['name' => 'Nope'])->assertFailed();
    $this->artisan('module:disable', ['name' => 'Blog'])->assertSuccessful();

    expect(InstalledModule::query()->where('name', 'Blog')->sole()->enabled)->toBeFalse();
});
