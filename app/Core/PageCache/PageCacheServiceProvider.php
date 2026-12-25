<?php

declare(strict_types=1);

namespace App\Core\PageCache;

use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Events\EntryRestored;
use App\Core\Content\Events\EntryScheduled;
use App\Core\Content\Events\EntryTrashed;
use App\Core\Content\Events\EntryUnpublished;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TermDeleted;
use App\Core\Content\Events\TermUpdated;
use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Media\Models\Media;
use App\Core\PageCache\Console\ClearPageCacheCommand;
use App\Core\PageCache\Console\PrunePageCacheCommand;
use App\Core\PageCache\Http\Middleware\CacheGuestPages;
use App\Core\PageCache\Http\Middleware\StartSessionIfResumed;
use App\Core\PageCache\Listeners\InvalidatePageCache;
use App\Models\User;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * The guest page cache (task 1.19): the `site.session` and `site.cache` middleware of the public
 * routes, and what makes cached pages stale. Entries and terms make their own pages and the lists
 * stale; settings (the theme and its settings included), modules, media and author names make
 * every page stale. Menus do it in their actions; deploys and changed theme files with
 * `php artisan page-cache:clear`.
 */
final class PageCacheServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PageCacheTags::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('site.session', StartSessionIfResumed::class);
        $router->aliasMiddleware('site.cache', CacheGuestPages::class);

        Event::listen(
            [EntryPublished::class, EntryUnpublished::class, EntryScheduled::class, EntryTrashed::class, EntryRestored::class, EntryUpdated::class],
            [InvalidatePageCache::class, 'entry'],
        );
        Event::listen([TermUpdated::class, TermDeleted::class], [InvalidatePageCache::class, 'term']);

        $hooks = $this->app->make(HookManager::class);
        foreach ([CoreHooks::SETTINGS_UPDATED, CoreHooks::MODULE_ENABLED, CoreHooks::MODULE_DISABLED] as $hook) {
            $hooks->action($hook, fn () => $this->app->make(InvalidatePageCache::class)->site());
        }

        // Images and their alt text appear on many pages; so do author names.
        Event::listen(
            ['eloquent.updated: '.Media::class, 'eloquent.deleted: '.Media::class],
            fn () => $this->app->make(InvalidatePageCache::class)->site(),
        );
        Event::listen('eloquent.updated: '.User::class, function (User $user): void {
            if ($user->wasChanged('name')) {
                $this->app->make(InvalidatePageCache::class)->site();
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([ClearPageCacheCommand::class, PrunePageCacheCommand::class]);
        }
    }
}
