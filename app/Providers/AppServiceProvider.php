<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production: no lazy loading (N+1), no silently discarded attributes,
        // no access to attributes that were not loaded (docs/07 "Mass assignment").
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
