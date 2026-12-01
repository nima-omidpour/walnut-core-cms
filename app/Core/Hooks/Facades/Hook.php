<?php

declare(strict_types=1);

namespace App\Core\Hooks\Facades;

use App\Core\Hooks\HookManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string action(string $hook, callable|string $listener, int $priority = 10)
 * @method static string filter(string $hook, callable|string $listener, int $priority = 10)
 * @method static bool removeAction(string $hook, callable|string $listener)
 * @method static bool removeFilter(string $hook, callable|string $listener)
 * @method static bool hasAction(string $hook)
 * @method static bool hasFilter(string $hook)
 * @method static void doAction(string $hook, mixed ...$arguments)
 * @method static mixed applyFilters(string $hook, mixed $value, mixed ...$arguments)
 *
 * @see HookManager
 */
final class Hook extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HookManager::class;
    }
}
