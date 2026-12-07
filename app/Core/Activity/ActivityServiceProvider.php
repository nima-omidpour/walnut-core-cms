<?php

declare(strict_types=1);

namespace App\Core\Activity;

use App\Core\Activity\Observers\RecordsModelChanges;
use App\Core\Activity\Policies\ActivityPolicy;
use App\Core\Activity\Support\TrackedModels;
use App\Core\Modules\PermissionRegistry;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

/**
 * The activity log (task 2.6): observers on the tracked models, the activity.view permission and
 * the read-only list API at /api/admin/v1/activity. Retention is the daily activitylog:clean in
 * routes/console.php (365 days).
 */
final class ActivityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Activity', ActivityPolicy::PERMISSIONS);

        Gate::policy(Activity::class, ActivityPolicy::class);

        foreach (TrackedModels::all() as $class => $config) {
            $observer = new RecordsModelChanges($config['module'], $config['attributes'], $config['label']);

            // Not Model::observe(): it keeps only the class name and rebuilds the observer from the
            // container, which cannot supply these constructor arguments.
            foreach (['created', 'updated', 'deleted', 'forceDeleted'] as $event) {
                Event::listen("eloquent.{$event}: {$class}", $observer->{$event}(...));
            }
        }

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
