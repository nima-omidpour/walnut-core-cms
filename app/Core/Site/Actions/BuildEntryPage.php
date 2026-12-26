<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Actions\RenderEntryContent;
use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\EntryUrl;
use App\Core\Content\Support\LocalizedTerms;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\LanguageLinks;
use App\Core\I18n\SiteUrl;
use App\Core\PageCache\PageCache;
use App\Core\PageCache\PageCacheTags;
use App\Core\Seo\Actions\BuildSeoPage;
use App\Core\Seo\SeoPage;
use App\Core\Site\Support\Breadcrumbs;
use App\Core\Site\Support\PublicFormat;
use App\Core\Site\Support\TermTrail;
use App\Core\Site\View\EntryFieldValue;
use Illuminate\Support\HtmlString;

/**
 * Everything `theme::entry` needs for a published entry: the content HTML (from the rendered-HTML
 * cache), the featured image, breadcrumbs, the content type (`$type`), its filled custom fields
 * (`$fields`, task 3.2) and, for posts, date, author, categories and tags. A custom type gets its
 * terms grouped by taxonomy (`$terms`) and, when it is dated, date and author. Entries sit flat
 * in their URL; parents show only in the breadcrumbs.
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
        private readonly MakeEntryFieldValues $fields,
        private readonly ContentTypeRegistry $types,
        private readonly LanguageLinks $languages,
    ) {}

    /**
     * @return array{
     *     entry: Entry,
     *     title: string,
     *     excerpt: string|null,
     *     content: HtmlString,
     *     image: MediaImage|null,
     *     breadcrumbs: list<array{label: string, url: string|null}>,
     *     meta: array{date: string|null, datetime: string|null, author: array{name: string, url: string|null}|null, categories: list<array{name: string, url: string}>, tags: list<array{name: string, url: string}>}|null,
     *     type: ContentType,
     *     fields: list<EntryFieldValue>,
     *     terms: list<array{taxonomy: string, names: list<string>}>,
     *     preview: false,
     *     isFrontPage: bool,
     *     seo: SeoPage,
     * }
     */
    public function handle(Entry $entry, bool $isFrontPage = false): array
    {
        // The guest page cache keeps this page until the entry, a parent page or a term it shows changes.
        $this->tags->add(PageCache::entry((int) $entry->id));
        $this->languages->forEntry($entry);

        $imageId = MakeEntryCards::featuredImageId($entry);
        $image = $imageId !== null ? ($this->media->images([$imageId])[$imageId] ?? null) : null;

        $type = $entry->contentType();
        $isPost = $type->is(ContentType::POST);
        $breadcrumbs = match (true) {
            $isFrontPage => [],
            $isPost => $this->postTrail($entry)->items(),
            $type->isBuiltIn() => $this->pageTrail($entry, Breadcrumbs::start())->items(),
            default => $this->pageTrail($entry, $this->typeStart($type))->items(),
        };
        $meta = match (true) {
            $isPost => $this->postMeta($entry),
            $type->dated => $this->datedMeta($entry),
            default => null,
        };

        return [
            'entry' => $entry,
            'title' => $entry->title,
            'excerpt' => $entry->excerpt,
            'content' => $this->render->handle($entry),
            'image' => $image,
            'breadcrumbs' => $breadcrumbs,
            'meta' => $meta,
            'type' => $type,
            'fields' => $this->fields->handle($entry),
            'terms' => $type->isBuiltIn() ? [] : $this->typeTerms($entry, $type),
            'preview' => false,
            'isFrontPage' => $isFrontPage,
            'seo' => $this->seo->entry($entry, $breadcrumbs, $image, $isFrontPage),
        ];
    }

    private function postTrail(Entry $entry): Breadcrumbs
    {
        return Breadcrumbs::start()
            ->add(__('Blog'), SiteUrl::to('/'.EntryUrl::BLOG_PREFIX))
            ->add($entry->title);
    }

    /** Home, then the type's archive when it has one. */
    private function typeStart(ContentType $type): Breadcrumbs
    {
        $trail = Breadcrumbs::start();
        $archive = $type->archivePath();

        return $archive !== null ? $trail->add(__($type->label), SiteUrl::to($archive)) : $trail;
    }

    /** The start, then the published parent entries from the top down, then the entry. */
    private function pageTrail(Entry $entry, Breadcrumbs $trail): Breadcrumbs
    {
        $ancestors = [];
        $parentId = $entry->parent_id;
        for ($depth = 0; $parentId !== null && $depth < self::MAX_ANCESTORS; $depth++) {
            $parent = Entry::query()->whereKey($parentId)->first(['id', 'type', 'locale', 'slug', 'title', 'status', 'published_at', 'parent_id']);
            if ($parent === null) {
                break;
            }
            $this->tags->add(PageCache::entry((int) $parent->id));
            if ($parent->isPublished()) {
                $ancestors[] = $parent;
            }
            $parentId = $parent->parent_id;
        }

        foreach (array_reverse($ancestors) as $ancestor) {
            $trail->add($ancestor->title, EntryUrl::url($ancestor));
        }

        return $trail->add($entry->title);
    }

    /**
     * Date and author for a dated custom type. Author archives list posts only, so the author is
     * not a link.
     *
     * @return array{date: string|null, datetime: string|null, author: array{name: string, url: string|null}|null, categories: list<array{name: string, url: string}>, tags: list<array{name: string, url: string}>}
     */
    private function datedMeta(Entry $entry): array
    {
        $entry->loadMissing('author:id,name');
        $author = $entry->author;

        return [
            'date' => $entry->published_at !== null ? PublicFormat::date($entry->published_at) : null,
            'datetime' => $entry->published_at !== null ? PublicFormat::iso($entry->published_at) : null,
            'author' => $author !== null ? ['name' => $author->name, 'url' => null] : null,
            'categories' => [],
            'tags' => [],
        ];
    }

    /**
     * A custom type's terms, grouped by taxonomy in the order the type lists them. Custom
     * taxonomies have no public archive, so the terms are plain names.
     *
     * @return list<array{taxonomy: string, names: list<string>}>
     */
    private function typeTerms(Entry $entry, ContentType $type): array
    {
        $terms = $entry->terms()
            ->join('taxonomies', 'taxonomies.id', '=', 'terms.taxonomy_id')
            ->orderBy('terms.position')
            ->orderBy('terms.name')
            ->get(['terms.id', 'terms.name', 'terms.slug', 'taxonomies.key as taxonomy_key', 'taxonomies.name as taxonomy_name']);

        LocalizedTerms::apply($terms);

        $groups = [];
        foreach ($terms as $term) {
            /** @var Term $term */
            $key = (string) $term->getAttribute('taxonomy_key');
            if (! $this->types->allowsTaxonomy($type, $key)) {
                continue;
            }
            $this->tags->add(PageCache::term((int) $term->id));
            $groups[$key] ??= ['taxonomy' => (string) $term->getAttribute('taxonomy_name'), 'names' => []];
            $groups[$key]['names'][] = $term->name;
        }

        $ordered = [];
        foreach ($type->taxonomies ?? array_keys($groups) as $key) {
            if (isset($groups[$key])) {
                $ordered[] = $groups[$key];
            }
        }

        return $ordered;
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

        LocalizedTerms::apply($terms);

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
            'author' => $author !== null ? ['name' => $author->name, 'url' => SiteUrl::to('/author/'.$author->id)] : null,
            'categories' => $categories,
            'tags' => $tags,
        ];
    }
}
