<?php

use App\Core\Hooks\HookManager;
use Illuminate\Container\Container;

/**
 * @param  list<Throwable>  $reported
 */
function hooks(array &$reported = [], ?Container $container = null): HookManager
{
    return new HookManager(
        reporter: function (Throwable $e) use (&$reported): void {
            $reported[] = $e;
        },
        container: $container,
    );
}

final class AppendSuffixFilter
{
    public function __invoke(string $value): string
    {
        return $value.' (invokable)';
    }

    public function shout(string $value): string
    {
        return strtoupper($value);
    }
}

it('runs actions in priority order, lowest first', function () {
    $hooks = hooks();
    $calls = [];

    $hooks->action('test.ran', function () use (&$calls) {
        $calls[] = 'default';
    });
    $hooks->action('test.ran', function () use (&$calls) {
        $calls[] = 'late';
    }, 50);
    $hooks->action('test.ran', function () use (&$calls) {
        $calls[] = 'early';
    }, 1);

    $hooks->doAction('test.ran');

    expect($calls)->toBe(['early', 'default', 'late']);
});

it('keeps registration order for equal priorities', function () {
    $hooks = hooks();
    $calls = [];

    foreach (['first', 'second', 'third'] as $name) {
        $hooks->action('test.ran', function () use (&$calls, $name) {
            $calls[] = $name;
        }, 5);
    }

    $hooks->doAction('test.ran');

    expect($calls)->toBe(['first', 'second', 'third']);
});

it('passes action arguments to listeners', function () {
    $hooks = hooks();
    $received = null;

    $hooks->action('test.ran', function (string $a, int $b) use (&$received) {
        $received = [$a, $b];
    });
    $hooks->doAction('test.ran', 'x', 2);

    expect($received)->toBe(['x', 2]);
});

it('chains filters and returns the changed value', function () {
    $hooks = hooks();

    $hooks->filter('seo.title', fn (string $title) => $title.' | Site', 20);
    $hooks->filter('seo.title', fn (string $title) => strtoupper($title));
    $hooks->filter('seo.title', fn (string $title, string $suffix) => $title.$suffix, 30);

    expect($hooks->applyFilters('seo.title', 'home', '!'))->toBe('HOME | Site!');
});

it('returns the value unchanged when a filter has no listeners', function () {
    expect(hooks()->applyFilters('seo.title', 'home'))->toBe('home');
});

it('removes a hook by id or by the same listener', function () {
    $hooks = hooks();
    $upper = fn (string $v) => strtoupper($v);
    $id = $hooks->filter('seo.title', fn (string $v) => $v.'!');
    $hooks->filter('seo.title', $upper);

    expect($hooks->removeFilter('seo.title', $id))->toBeTrue()
        ->and($hooks->applyFilters('seo.title', 'home'))->toBe('HOME')
        ->and($hooks->removeFilter('seo.title', $upper))->toBeTrue()
        ->and($hooks->hasFilter('seo.title'))->toBeFalse()
        ->and($hooks->applyFilters('seo.title', 'home'))->toBe('home')
        ->and($hooks->removeFilter('seo.title', $upper))->toBeFalse();
});

it('removes an action', function () {
    $hooks = hooks();
    $ran = false;
    $listener = function () use (&$ran) {
        $ran = true;
    };

    $hooks->action('test.ran', $listener);
    expect($hooks->hasAction('test.ran'))->toBeTrue();

    $hooks->removeAction('test.ran', $listener);
    $hooks->doAction('test.ran');

    expect($ran)->toBeFalse()->and($hooks->hasAction('test.ran'))->toBeFalse();
});

it('keeps running other action listeners when one throws, and reports the error', function () {
    $reported = [];
    $hooks = hooks($reported);
    $calls = [];

    $hooks->action('test.ran', function () use (&$calls) {
        $calls[] = 'before';
    }, 1);
    $hooks->action('test.ran', fn () => throw new RuntimeException('listener broke'), 5);
    $hooks->action('test.ran', function () use (&$calls) {
        $calls[] = 'after';
    }, 9);

    $hooks->doAction('test.ran');

    expect($calls)->toBe(['before', 'after'])
        ->and($reported)->toHaveCount(1)
        ->and($reported[0]->getMessage())->toBe('listener broke');
});

it('skips a failing filter and keeps the value from the others', function () {
    $reported = [];
    $hooks = hooks($reported);

    $hooks->filter('seo.title', fn (string $v) => $v.' a', 1);
    $hooks->filter('seo.title', fn () => throw new RuntimeException('filter broke'), 2);
    $hooks->filter('seo.title', fn (string $v) => $v.' b', 3);

    expect($hooks->applyFilters('seo.title', 'x'))->toBe('x a b')
        ->and($reported)->toHaveCount(1);
});

it('resolves class-name listeners from the container when the hook fires', function () {
    $hooks = hooks(container: new Container);

    $hooks->filter('seo.title', AppendSuffixFilter::class);
    $hooks->filter('seo.title', AppendSuffixFilter::class.'@shout', 20);

    expect($hooks->applyFilters('seo.title', 'home'))->toBe('HOME (INVOKABLE)');
});

it('rejects hook names that are not lower-case dot-separated', function (string $name) {
    expect(fn () => hooks()->action($name, fn () => null))->toThrow(InvalidArgumentException::class);
})->with(['title', 'Seo.Title', 'seo title', 'seo.', '.seo']);
