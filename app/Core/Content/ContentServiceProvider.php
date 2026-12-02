<?php

declare(strict_types=1);

namespace App\Core\Content;

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\Types\ButtonBlock;
use App\Core\Content\Blocks\Types\ColumnBlock;
use App\Core\Content\Blocks\Types\ColumnsBlock;
use App\Core\Content\Blocks\Types\CtaBlock;
use App\Core\Content\Blocks\Types\DividerBlock;
use App\Core\Content\Blocks\Types\FaqBlock;
use App\Core\Content\Blocks\Types\GalleryBlock;
use App\Core\Content\Blocks\Types\HeadingBlock;
use App\Core\Content\Blocks\Types\HtmlBlock;
use App\Core\Content\Blocks\Types\ImageBlock;
use App\Core\Content\Blocks\Types\ParagraphBlock;
use App\Core\Content\Blocks\Types\QuoteBlock;
use App\Core\Content\Blocks\Types\VideoBlock;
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
        ParagraphBlock::class,
        HeadingBlock::class,
        ImageBlock::class,
        GalleryBlock::class,
        VideoBlock::class,
        ButtonBlock::class,
        ColumnsBlock::class,
        ColumnBlock::class,
        QuoteBlock::class,
        HtmlBlock::class,
        FaqBlock::class,
        CtaBlock::class,
        DividerBlock::class,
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
