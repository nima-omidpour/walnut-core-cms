<?php

declare(strict_types=1);

namespace App\Core\Hooks;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class HookServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HookManager::class, static fn (Application $app): HookManager => new HookManager(
            reporter: static function (Throwable $e) use ($app): void {
                $app->make(ExceptionHandler::class)->report($e);
            },
            container: $app,
            events: static fn () => $app->make('events'),
        ));
    }
}
