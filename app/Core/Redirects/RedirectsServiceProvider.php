<?php

declare(strict_types=1);

namespace App\Core\Redirects;

use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TermUpdated;
use App\Core\Modules\PermissionRegistry;
use App\Core\Redirects\Listeners\RedirectChangedSlugs;
use App\Core\Redirects\Models\Redirect;
use App\Core\Redirects\Policies\RedirectPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Redirects and the 404 log (task 1.17): the redirects.manage permission and policy, the admin
 * API, and automatic redirects when a public slug changes. Redirects are followed, and 404s
 * logged, by the 404 page (App\Core\Site\Http\NotFoundPage).
 */
final class RedirectsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Redirects', RedirectPolicy::PERMISSIONS);

        Gate::policy(Redirect::class, RedirectPolicy::class);

        Event::listen(EntryUpdated::class, [RedirectChangedSlugs::class, 'entry']);
        Event::listen(TermUpdated::class, [RedirectChangedSlugs::class, 'term']);

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
