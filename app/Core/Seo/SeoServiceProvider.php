<?php

declare(strict_types=1);

namespace App\Core\Seo;

use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Events\EntryRestored;
use App\Core\Content\Events\EntryTrashed;
use App\Core\Content\Events\EntryUnpublished;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TermUpdated;
use App\Core\Seo\Console\BuildSitemapsCommand;
use App\Core\Seo\Http\Controllers\RobotsController;
use App\Core\Seo\Jobs\BuildSitemapsJob;
use App\Core\Seo\View\SeoHead;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * The SEO module: the `<x-seo>` component that prints each public page's search engine head
 * (task 1.16), and the sitemaps and `/robots.txt` (task 1.18). Entry and term SEO fields are
 * saved by the content actions through SaveSeoMeta.
 */
final class SeoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Blade::component('seo', SeoHead::class);

        // Anything that changes which public addresses exist, or whether they are indexable,
        // queues one sitemap rebuild (BuildSitemapsJob drops duplicates while one is waiting).
        Event::listen(
            [EntryPublished::class, EntryUnpublished::class, EntryTrashed::class, EntryRestored::class, EntryUpdated::class, TermUpdated::class],
            fn () => BuildSitemapsJob::dispatch(),
        );

        if ($this->app->runningInConsole()) {
            $this->commands([BuildSitemapsCommand::class]);
        }

        // Before the public page route, which would otherwise take `robots.txt` as a slug.
        if (! $this->app->routesAreCached()) {
            Route::get('/robots.txt', RobotsController::class)->name('site.robots');
        }
    }
}
