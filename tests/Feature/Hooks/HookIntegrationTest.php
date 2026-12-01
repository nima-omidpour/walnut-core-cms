<?php

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\Events\ActionDispatched;
use App\Core\Hooks\Facades\Hook;
use App\Core\Hooks\HookManager;
use App\Core\Modules\Actions\DisableModule;
use App\Core\Modules\Actions\EnableModule;
use App\Core\Modules\ModuleKernel;
use App\Core\Modules\ModuleManifest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['walnut.modules.path' => base_path('tests/Fixtures/Modules')]);
});

it('is one shared instance behind the Hook facade', function () {
    Hook::filter('seo.title', fn (string $t) => $t.'!');

    expect(app(HookManager::class)->applyFilters('seo.title', 'home'))->toBe('home!');
});

it('dispatches every action as a Laravel event', function () {
    Event::fake([ActionDispatched::class]);

    Hook::doAction('test.ran', 'a', 1);

    Event::assertDispatched(
        ActionDispatched::class,
        fn (ActionDispatched $event) => $event->hook === 'test.ran' && $event->arguments === ['a', 1],
    );
});

it('reports a failing listener through the exception handler', function () {
    Exceptions::fake();

    Hook::action('test.ran', fn () => throw new RuntimeException('listener broke'));
    Hook::doAction('test.ran');

    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'listener broke');
});

it('fires module.enabled and module.disabled', function () {
    $fired = [];
    Hook::action(CoreHooks::MODULE_ENABLED, function (ModuleManifest $module) use (&$fired) {
        $fired[] = 'enabled:'.$module->name;
    });
    Hook::action(CoreHooks::MODULE_DISABLED, function (string $name) use (&$fired) {
        $fired[] = 'disabled:'.$name;
    });

    app(EnableModule::class)->handle('Blog');
    app(DisableModule::class)->handle('Blog');

    expect($fired)->toBe(['enabled:Blog', 'disabled:Blog']);
});

it('fires modules.loaded with the loaded modules', function () {
    app(EnableModule::class)->handle('Blog');
    $loaded = null;
    Hook::action(CoreHooks::MODULES_LOADED, function (array $modules) use (&$loaded) {
        $loaded = array_keys($modules);
    });

    app()->build(ModuleKernel::class)->loadEnabledModules();

    expect($loaded)->toBe(['Blog']);
});
