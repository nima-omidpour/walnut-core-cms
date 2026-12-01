<?php

declare(strict_types=1);

namespace App\Core\Hooks;

use App\Core\Hooks\Events\ActionDispatched;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use InvalidArgumentException;
use Throwable;

/**
 * WordPress-style actions and filters with priorities, on top of Laravel events.
 *
 * - Lower priority numbers run first (default 10). Equal priorities run in registration order.
 * - An action listener is called with the action's arguments; its return value is ignored.
 *   After the listeners, an {@see ActionDispatched} Laravel event is dispatched, so normal
 *   Laravel listeners (including queued ones) and Event::fake() work too.
 * - A filter listener receives the value plus extra arguments and returns the new value.
 * - A listener that throws is reported and skipped; the other listeners still run, and a
 *   failing filter leaves the value unchanged.
 * - A listener may be a callable, an invokable class name or "Class@method"; class names are
 *   resolved from the container when the hook fires.
 */
final class HookManager
{
    public const DEFAULT_PRIORITY = 10;

    private const NAME_PATTERN = '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/';

    private const ACTION = 'action';

    private const FILTER = 'filter';

    /** @var array<self::ACTION|self::FILTER, array<string, array<int, array<string, callable|string>>>> */
    private array $listeners = [self::ACTION => [], self::FILTER => []];

    private int $sequence = 0;

    /**
     * @param  Closure(Throwable): void  $reporter  receives exceptions thrown by listeners
     * @param  (Closure(): Dispatcher)|null  $events  returns the current event dispatcher; looked up
     *                                                on every action so Event::fake() is honoured
     */
    public function __construct(
        private readonly Closure $reporter,
        private readonly ?Container $container = null,
        private readonly ?Closure $events = null,
    ) {}

    /**
     * @param  callable|string  $listener  callable, invokable class name or "Class@method"
     * @return string an id that can be passed to {@see removeAction()}
     */
    public function action(string $hook, callable|string $listener, int $priority = self::DEFAULT_PRIORITY): string
    {
        return $this->add(self::ACTION, $hook, $listener, $priority);
    }

    /**
     * @param  callable|string  $listener  callable, invokable class name or "Class@method"
     * @return string an id that can be passed to {@see removeFilter()}
     */
    public function filter(string $hook, callable|string $listener, int $priority = self::DEFAULT_PRIORITY): string
    {
        return $this->add(self::FILTER, $hook, $listener, $priority);
    }

    /**
     * @param  callable|string  $listener  the id returned when it was added, or the same listener
     */
    public function removeAction(string $hook, callable|string $listener): bool
    {
        return $this->remove(self::ACTION, $hook, $listener);
    }

    /**
     * @param  callable|string  $listener  the id returned when it was added, or the same listener
     */
    public function removeFilter(string $hook, callable|string $listener): bool
    {
        return $this->remove(self::FILTER, $hook, $listener);
    }

    public function hasAction(string $hook): bool
    {
        return ($this->listeners[self::ACTION][$hook] ?? []) !== [];
    }

    public function hasFilter(string $hook): bool
    {
        return ($this->listeners[self::FILTER][$hook] ?? []) !== [];
    }

    public function doAction(string $hook, mixed ...$arguments): void
    {
        $this->assertValidName($hook);

        foreach ($this->ordered(self::ACTION, $hook) as $listener) {
            try {
                $this->call($listener, $arguments);
            } catch (Throwable $e) {
                ($this->reporter)($e);
            }
        }

        if ($this->events !== null) {
            ($this->events)()->dispatch(new ActionDispatched($hook, array_values($arguments)));
        }
    }

    public function applyFilters(string $hook, mixed $value, mixed ...$arguments): mixed
    {
        $this->assertValidName($hook);

        foreach ($this->ordered(self::FILTER, $hook) as $listener) {
            try {
                $value = $this->call($listener, [$value, ...$arguments]);
            } catch (Throwable $e) {
                ($this->reporter)($e);
            }
        }

        return $value;
    }

    /**
     * @param  self::ACTION|self::FILTER  $type
     */
    private function add(string $type, string $hook, callable|string $listener, int $priority): string
    {
        $this->assertValidName($hook);

        $id = sprintf('%s#%d', $hook, ++$this->sequence);
        $this->listeners[$type][$hook][$priority][$id] = $listener;

        return $id;
    }

    /**
     * @param  self::ACTION|self::FILTER  $type
     */
    private function remove(string $type, string $hook, callable|string $listener): bool
    {
        $removed = false;

        foreach ($this->listeners[$type][$hook] ?? [] as $priority => $listeners) {
            foreach ($listeners as $id => $registered) {
                if ($id === $listener || $registered === $listener) {
                    unset($this->listeners[$type][$hook][$priority][$id]);
                    $removed = true;
                }
            }

            if (($this->listeners[$type][$hook][$priority] ?? []) === []) {
                unset($this->listeners[$type][$hook][$priority]);
            }
        }

        if (($this->listeners[$type][$hook] ?? []) === []) {
            unset($this->listeners[$type][$hook]);
        }

        return $removed;
    }

    /**
     * Listeners sorted by priority; equal priorities keep registration order.
     *
     * @param  self::ACTION|self::FILTER  $type
     * @return list<callable|string>
     */
    private function ordered(string $type, string $hook): array
    {
        $byPriority = $this->listeners[$type][$hook] ?? [];
        ksort($byPriority);

        $ordered = [];
        foreach ($byPriority as $listeners) {
            foreach ($listeners as $listener) {
                $ordered[] = $listener;
            }
        }

        return $ordered;
    }

    /**
     * @param  array<int|string, mixed>  $arguments
     */
    private function call(callable|string $listener, array $arguments): mixed
    {
        $arguments = array_values($arguments);

        if (is_callable($listener)) {
            return $listener(...$arguments);
        }

        [$class, $method] = str_contains($listener, '@')
            ? explode('@', $listener, 2)
            : [$listener, '__invoke'];

        $instance = $this->container !== null ? $this->container->make($class) : new $class;

        return $instance->{$method}(...$arguments);
    }

    private function assertValidName(string $hook): void
    {
        if (preg_match(self::NAME_PATTERN, $hook) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Hook name "%s" must be lower-case dot-separated words, e.g. "seo.title".',
                $hook,
            ));
        }
    }
}
