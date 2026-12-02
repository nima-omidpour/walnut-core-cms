<?php

declare(strict_types=1);

namespace App\Core\Content;

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\Types\ButtonBlock;
use App\Core\Content\Blocks\Types\HeadingBlock;
use App\Core\Content\Models\Entry;
use App\Core\Content\Policies\EntryPolicy;
use App\Core\Modules\PermissionRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Content (entries, taxonomies, terms, blocks): declares the content.* permissions, the entry
 * policy, the core block types and the admin API routes.
 */
final class ContentServiceProvider extends ServiceProvider
{
    /** The block types the core ships (ADR 0007). Modules register theirs in their own provider. */
    public const CORE_BLOCKS = [
        HeadingBlock::class,
        ButtonBlock::class,
    ];

    public function register(): void
    {
        $this->app->singleton(BlockRegistry::class, function (): BlockRegistry {
            $registry = new BlockRegistry;
            foreach (self::CORE_BLOCKS as $block) {
                $registry->register(new $block);
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Content', EntryPolicy::PERMISSIONS);

        Gate::policy(Entry::class, EntryPolicy::class);

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
