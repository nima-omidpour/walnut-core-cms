<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\EntryUrl;
use App\Core\Content\Support\LocalizedTerms;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\JalaliDate;
use App\Core\I18n\LanguageLinks;
use App\Core\I18n\SiteUrl;
use App\Core\PageCache\PageCache;
use App\Core\PageCache\PageCacheTags;
use App\Core\Seo\Actions\BuildSeoPage;
use App\Core\Seo\SeoPage;
use App\Core\Site\Support\Breadcrumbs;
use App\Core\Site\Support\PaginationLinks;
use App\Core\Site\Support\PublicFormat;
use App\Core\Site\Support\TermTrail;
use App\Core\Site\View\EntryCard;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The data of every public list page (`theme::archive`, `theme::home`, `theme::search`): the
 * blog, the archives of custom content types, category and tag archives, an author's posts, the Jalali year and month archives, the
 * home page's latest posts and search results. Each one is a heading, an optional description,
 * entry cards, page links and breadcrumbs.
 *
 * Author and date archives with no posts are 404s, so they cannot be used to probe for users or
 * fill the index with empty pages. An existing category or tag without posts is a normal page.
 */
final class BuildListPage
{
    private const HOME = 'home';

    private const LIST = 'list';

    private const SEARCH = 'search';

    public function __construct(
        private readonly ListPublishedPosts $posts,
        private readonly SearchPublishedEntries $search,
        private readonly MakeEntryCards $cards,
        private readonly BuildSeoPage $seo,
        private readonly PageCacheTags $tags,
        private readonly LanguageLinks $languages,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function latest(int $page): array
    {
        $this->languages->forPath('/');

        return $this->page($this->posts->handle($page), __('Latest posts'), null, [], self::HOME);
    }

    /**
     * @return array<string, mixed>
     */
    public function blog(int $page): array
    {
        $this->languages->forPath('/'.EntryUrl::BLOG_PREFIX);

        return $this->page(
            $this->posts->handle($page),
            __('Blog'),
            null,
            Breadcrumbs::start()->add(__('Blog'))->items(),
        );
    }

    /**
     * The archive of a custom content type at `/{prefix}` (task 3.2): its published entries,
     * newest first. The view also gets the type as `$type`.
     *
     * @return array<string, mixed>
     */
    public function type(ContentType $type, int $page): array
    {
        $label = __($type->label);
        $archive = $type->archivePath();
        if ($archive !== null) {
            $this->languages->forPath($archive);
        }

        return [
            ...$this->page($this->posts->handle($page, null, $type), $label, null, Breadcrumbs::start()->add($label)->items()),
            'type' => $type,
        ];
    }

    /**
     * A category or tag archive. `$taxonomyKey` is one of the built-in keys.
     *
     * @return array<string, mixed>
     */
    public function term(string $taxonomyKey, string $slug, int $page): array
    {
        $term = LocalizedTerms::find($taxonomyKey, $slug);
        if ($term === null) {
            throw new NotFoundHttpException;
        }

        // Only the address with the exact slug is cached (see FindPublishedEntry).
        if ($term->slug !== $slug) {
            $this->tags->doNotStore();
        }

        $this->languages->forPath(LocalizedTerms::paths($term, $taxonomyKey));

        $termId = (int) $term->id;
        $posts = $this->posts->handle($page, fn (Builder $query) => $query->whereIn(
            'id',
            fn (QueryBuilder $sub) => $sub->select('entry_id')->from('entry_term')->where('term_id', $termId),
        ));

        $trail = Breadcrumbs::start()->add(__('Blog'), SiteUrl::to('/'.EntryUrl::BLOG_PREFIX));
        foreach (TermTrail::ancestors($term) as $ancestor) {
            $trail->add($ancestor->name, TermTrail::url($ancestor, $taxonomyKey));
        }
        $trail->add($term->name);

        $heading = $taxonomyKey === Taxonomy::CATEGORY
            ? __('Category: :name', ['name' => $term->name])
            : __('Tag: :name', ['name' => $term->name]);

        return $this->page($posts, $heading, $term->description, $trail->items(), term: $term);
    }

    /**
     * @return array<string, mixed>
     */
    public function author(int $userId, int $page): array
    {
        $author = User::query()->whereKey($userId)->first(['id', 'name']);
        if ($author === null) {
            throw new NotFoundHttpException;
        }

        $posts = $this->posts->handle($page, fn (Builder $query) => $query->where('author_id', $userId));
        if ($posts->total() === 0) {
            throw new NotFoundHttpException;
        }

        return $this->page(
            $posts,
            __('Posts by :name', ['name' => $author->name]),
            null,
            Breadcrumbs::start()->add(__('Blog'), SiteUrl::to('/'.EntryUrl::BLOG_PREFIX))->add($author->name)->items(),
        );
    }

    /**
     * Posts published in a Jalali year, or in one month of it, in the display timezone.
     *
     * @return array<string, mixed>
     */
    public function date(int $year, ?int $month, int $page): array
    {
        $from = JalaliDate::toGregorian($year, $month ?? 1, 1);
        $until = match (true) {
            $month === null, $month === 12 => JalaliDate::toGregorian($year + 1, 1, 1),
            default => JalaliDate::toGregorian($year, $month + 1, 1),
        };

        $posts = $this->posts->handle($page, fn (Builder $query) => $query
            ->where('published_at', '>=', $from)
            ->where('published_at', '<', $until));
        if ($posts->total() === 0) {
            throw new NotFoundHttpException;
        }

        $yearLabel = PublicFormat::number($year);
        $trail = Breadcrumbs::start()->add(__('Blog'), SiteUrl::to('/'.EntryUrl::BLOG_PREFIX));
        if ($month === null) {
            $trail->add($yearLabel);
            $heading = __('Archive: :period', ['period' => $yearLabel]);
        } else {
            $monthLabel = PublicFormat::month($from);
            $trail->add($yearLabel, SiteUrl::to('/archive/'.$year))->add($monthLabel);
            $heading = __('Archive: :period', ['period' => $monthLabel]);
        }

        return $this->page($posts, $heading, null, $trail->items());
    }

    /**
     * Search results; an empty query shows only the form.
     *
     * @return array<string, mixed>
     */
    public function search(string $query, int $page): array
    {
        $trail = Breadcrumbs::start()->add(__('Search'))->items();

        if ($query === '') {
            if ($page > 1) {
                throw new NotFoundHttpException;
            }

            return ['query' => '', 'heading' => __('Search'), 'title' => __('Search'), 'description' => null, 'cards' => [], 'paginator' => null, 'pages' => null, 'breadcrumbs' => $trail, 'seo' => $this->seo->search(__('Search'))];
        }

        $results = $this->search->handle($query, $page);

        return [
            'query' => $query,
            'total' => $results->total(),
            'count' => PublicFormat::number($results->total()),
            ...$this->page($results, __('Search results for “:query”', ['query' => $query]), null, $trail, self::SEARCH),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, Entry>  $paginator
     * @param  list<array{label: string, url: string|null}>  $breadcrumbs
     * @param  self::HOME|self::LIST|self::SEARCH  $kind
     * @return array{heading: string, title: string, description: string|null, cards: list<EntryCard>, paginator: LengthAwarePaginator<int, Entry>, pages: array{previous: string|null, next: string|null, pages: list<array{label: string, url: string|null, current: bool}>}, breadcrumbs: list<array{label: string, url: string|null}>, seo: SeoPage}
     */
    private function page(LengthAwarePaginator $paginator, string $heading, ?string $description, array $breadcrumbs, string $kind = self::LIST, ?Term $term = null): array
    {
        // The guest page cache keeps a list until an entry or term the public can see changes.
        $this->tags->add(PageCache::LISTS);
        if ($term !== null) {
            $this->tags->add(PageCache::term((int) $term->id));
        }

        $current = $paginator->currentPage();
        // For <title>: later pages say which page they are, so each has its own title.
        $title = $current > 1
            ? __(':heading, page :number', ['heading' => $heading, 'number' => PublicFormat::number($current)])
            : $heading;
        $description = $description !== null && trim($description) !== '' ? $description : null;
        // Each page of a list is its own canonical (docs/07).
        $canonical = PaginationLinks::url($paginator, $current);

        return [
            'heading' => $heading,
            'title' => $title,
            'description' => $description,
            'seo' => match ($kind) {
                self::HOME => $this->seo->home($current, $title, $canonical),
                self::SEARCH => $this->seo->search($title),
                default => $this->seo->listing($title, $description, $canonical, $breadcrumbs, $current, $term),
            },
            'cards' => $this->cards->handle($paginator->items()),
            'paginator' => $paginator,
            'pages' => PaginationLinks::for($paginator),
            'breadcrumbs' => $breadcrumbs,
        ];
    }
}
