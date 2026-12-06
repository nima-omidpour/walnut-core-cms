<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Actions\RenderEntryContent;
use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\EntryUrl;
use App\Core\PageCache\PageCache;
use App\Core\PageCache\PageCacheTags;
use App\Core\Seo\Actions\BuildSeoPage;
use App\Core\Seo\SeoPage;
use App\Core\Site\Support\Breadcrumbs;
use App\Core\Site\Support\PublicFormat;
use App\Core\Site\Support\TermTrail;
use Illuminate\Support\HtmlString;

/**
 * Everything `theme::entry` needs for a published page or post: the content HTML (from the
 * rendered-HTML cache), the featured image, breadcrumbs and, for posts, date, author, categories
 * and tags. Pages sit flat at `/{slug}`; their parents show only in the breadcrumbs.
 */
final class BuildEntryPage
{
    /** Stops the walk up the page tree if the data is broken. */
    private const MAX_ANCESTORS = 10;

    public function __construct(
        private readonly RenderEntryContent $render,
        private readonly MediaResolver $media,
        private readonly BuildSeoPage $seo,
        private readonly PageCacheTags $tags,
    ) {}

    /**
     * @return array{
     *     entry: Entry,
     *     title: string,
     *     excerpt: string|null,
     *     content: HtmlString,
     *     image: MediaImage|null,
     *     breadcrumbs: list<array{label: string, url: string|null}>,
     *     meta: array{date: string|null, datetime: string|null, author: array{name: string, url: string}|null, categories: list<array{name: string, url: string}>, tags: list<array{name: string, url: string}>}|null,
     *     preview: false,
     *     isFrontPage: bool,
     *     seo: SeoPage,
     * }
     */
    public function handle(Entry $entry, bool $isFrontPage = false): array
    {
        // The guest page cache keeps this page until the entry, a parent page or a term it shows changes.
        $this->tags->add(PageCache::entry((int) $entry->id));

        $imageId = MakeEntryCards::featuredImageId($entry);
        $image = $imageId !== null ? ($this->media->images([$imageId])[$imageId] ?? null) : null;

        $isPost = $entry->type === EntryType::Post;
        $breadcrumbs = $isFrontPage ? [] : ($isPost ? $this->postTrail($entry) : $this->pageTrail($entry))->items();

        return [
            'entry' => $entry,
            'title' => $entry->title,
            'excerpt' => $entry->excerpt,
            'content' => $this->render->handle($entry),
            'image' => $image,
            'breadcrumbs' => $breadcrumbs,
            'meta' => $isPost ? $this->postMeta($entry) : null,
            'preview' => false,
            'isFrontPage' => $isFrontPage,
            'seo' => $this->seo->entry($entry, $breadcrumbs, $image, $isFrontPage),
        ];
    }

    private function postTrail(Entry $entry): Breadcrumbs
    {
        return Breadcrumbs::start()
            ->add(__('Blog'), url('/'.EntryUrl::BLOG_PREFIX))
            ->add($entry->title);
    }

    /** Home, then the published parent pages from the top down, then the page. */
    private function pageTrail(Entry $entry): Breadcrumbs
    {
        $ancestors = [];
        $parentId = $entry->parent_id;
        for ($depth = 0; $parentId !== null && $depth < self::MAX_ANCESTORS; $depth++) {
            $parent = Entry::query()->whereKey($parentId)->first(['id', 'type', 'slug', 'title', 'status', 'published_at', 'parent_id']);
            if ($parent === null) {
                break;
            }
            $this->tags->add(PageCache::entry((int) $parent->id));
            if ($parent->isPublished()) {
                $ancestors[] = $parent;
            }
            $parentId = $parent->parent_id;
        }

        $trail = Breadcrumbs::start();
        foreach (array_reverse($ancestors) as $ancestor) {
            $trail->add($ancestor->title, EntryUrl::url($ancestor));
        }

        return $trail->add($entry->title);
    }

    /**
     * @return array{date: string|null, datetime: string|null, author: array{name: string, url: string}|null, categories: list<array{name: string, url: string}>, tags: list<array{name: string, url: string}>}
     */
    private function postMeta(Entry $entry): array
    {
        $entry->loadMissing('author:id,name');

        // The terms with their taxonomy key, in one query.
        $terms = $entry->terms()
            ->join('taxonomies', 'taxonomies.id', '=', 'terms.taxonomy_id')
            ->whereIn('taxonomies.key', [Taxonomy::CATEGORY, Taxonomy::TAG])
            ->orderBy('terms.position')
            ->orderBy('terms.name')
            ->get(['terms.id', 'terms.name', 'terms.slug', 'taxonomies.key as taxonomy_key']);

        $categories = [];
        $tags = [];
        foreach ($terms as $term) {
            /** @var Term $term */
            $this->tags->add(PageCache::term((int) $term->id));
            $key = $term->getAttribute('taxonomy_key');
            if ($key === Taxonomy::CATEGORY) {
                $categories[] = ['name' => $term->name, 'url' => TermTrail::url($term, Taxonomy::CATEGORY)];
            } elseif ($key === Taxonomy::TAG) {
                $tags[] = ['name' => $term->name, 'url' => TermTrail::url($term, Taxonomy::TAG)];
            }
        }

        $author = $entry->author;

        return [
            'date' => $entry->published_at !== null ? PublicFormat::date($entry->published_at) : null,
            'datetime' => $entry->published_at !== null ? PublicFormat::iso($entry->published_at) : null,
            'author' => $author !== null ? ['name' => $author->name, 'url' => url('/author/'.$author->id)] : null,
            'categories' => $categories,
            'tags' => $tags,
        ];
    }
}
