<?php

declare(strict_types=1);

namespace App\Core\Content;

use App\Core\Content\Actions\RenderEntryContent;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Blocks\Media\NullMediaResolver;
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
use App\Core\Content\Blocks\Types\ReusableBlockType;
use App\Core\Content\Blocks\Types\VideoBlock;
use App\Core\Content\Console\RebuildSearchIndexCommand;
use App\Core\Content\Events\EntryEvent;
use App\Core\Content\Events\EntryRestored;
use App\Core\Content\Events\EntryTrashed;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Jobs\IndexEntryJob;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Policies\EntryPolicy;
use App\Core\Content\Policies\LibraryPolicy;
use App\Core\Content\Policies\TaxonomyPolicy;
use App\Core\Content\Policies\TermPolicy;
use App\Core\Content\Support\ContentHtmlSanitizer;
use App\Core\Content\Support\FrontPage;
use App\Core\Content\Support\ReusableBlocks;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\Modules\PermissionRegistry;
use Illuminate\Support\Facades\Event;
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
        ReusableBlockType::class,
    ];

    public function register(): void
    {
        // Reusable blocks of the content library (task 3.3), read once per request.
        $this->app->singleton(ReusableBlocks::class);

        $this->app->singleton(BlockRegistry::class, function (): BlockRegistry {
            $registry = new BlockRegistry;
            foreach (self::CORE_BLOCKS as $block) {
                $registry->register($this->app->make($block));
            }

            return $registry;
        });

        // Page and post, plus the types modules register in their own providers (task 3.2).
        $this->app->singleton(ContentTypeRegistry::class);

        // The front page in each language, read once per request.
        $this->app->scoped(FrontPage::class);

        // Images are found through the media library once it exists (task 1.11 binds its own).
        $this->app->bindIf(MediaResolver::class, NullMediaResolver::class);
        $this->app->singleton(ContentHtmlSanitizer::class);
    }

    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Content', EntryPolicy::PERMISSIONS);

        Gate::policy(Entry::class, EntryPolicy::class);
        Gate::policy(ReusableBlock::class, LibraryPolicy::class);
        Gate::policy(PageTemplate::class, LibraryPolicy::class);
        Gate::policy(Taxonomy::class, TaxonomyPolicy::class);
        Gate::policy(Term::class, TermPolicy::class);

        // A save, trash or restore clears the entry's rendered HTML (RenderEntryContent).
        Event::listen(
            [EntryUpdated::class, EntryTrashed::class, EntryRestored::class],
            fn (EntryEvent $event) => $this->app->make(RenderEntryContent::class)->forget((int) $event->entry->id),
        );

        // The search text follows what visitors read (task 3.5), whatever saved the entry.
        Entry::saved(function (Entry $entry): void {
            if ($entry->wasRecentlyCreated || $entry->wasChanged(['title', 'excerpt', 'content', 'fields'])) {
                IndexEntryJob::dispatch((int) $entry->id)->afterCommit();
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([RebuildSearchIndexCommand::class]);
        }

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
