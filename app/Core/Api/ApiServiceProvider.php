<?php

declare(strict_types=1);

namespace App\Core\Api;

use App\Core\Modules\PermissionRegistry;
use App\Models\User;
use Dedoc\Scramble\Scramble;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Admin API plumbing: the rate limit, the OpenAPI docs and who may read them.
 */
final class ApiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Generous for a busy editor, low enough to slow down a script on a stolen session.
        RateLimiter::for(AdminApi::RATE_LIMITER, fn (Request $request): Limit => Limit::perMinute(120)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->app->make(PermissionRegistry::class)->register('System', ['system.api_docs']);

        // OpenAPI docs at /docs/api (docs/04). Outside the local environment Scramble asks this
        // gate, so production needs the system.api_docs permission (docs/07).
        Gate::define('viewApiDocs', fn (?User $user): bool => $user?->checkPermissionTo('system.api_docs') ?? false);

        Scramble::configure()->routes(
            fn (Route $route): bool => str_starts_with($route->uri(), AdminApi::PREFIX.'/'),
        );
    }
}
