<?php

declare(strict_types=1);

namespace App\Core\Site\Http\Controllers;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Support\EntryUrl;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\SiteUrl;
use App\Core\PageCache\PageCacheTags;
use App\Core\Site\Actions\BuildEntryPage;
use App\Core\Site\Actions\BuildListPage;
use App\Core\Site\Actions\FindPublishedEntry;
use App\Core\Site\Actions\SearchPublishedEntries;
use App\Core\Site\Support\PageNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The public site (task 1.15). Read-only: it finds what to show through the Site actions and
 * hands it to the active theme's templates. Routes are in routes/web.php.
 *
 * The actions are injected per call, not in a constructor: the router keeps controller
 * instances, and the actions hold request-scoped services such as the settings.
 */
final class SiteController
{
    /** The chosen front page, or the latest posts. */
    public function home(Request $request, FindPublishedEntry $entries, BuildEntryPage $entryPage, BuildListPage $lists): View
    {
        $page = PageNumber::from($request);
        $front = $entries->frontPage();

        if ($front !== null) {
            if ($page > 1) {
                throw new NotFoundHttpException;
            }

            return $this->entryView($front, $entryPage->handle($front, isFrontPage: true));
        }

        return view('theme::home', $lists->latest($page));
    }

    public function blog(Request $request, BuildListPage $lists): View
    {
        return view('theme::archive', $lists->blog(PageNumber::from($request)));
    }

    public function post(string $slug, FindPublishedEntry $entries, BuildEntryPage $entryPage): View
    {
        $post = $entries->handle(ContentType::POST, $slug);

        return $this->entryView($post, $entryPage->handle($post));
    }

    /**
     * A page at `/{slug}`; the front page's own address redirects to `/`. A custom content type's
     * prefix shows that type's archive instead (task 3.2).
     */
    public function page(Request $request, string $slug, ContentTypeRegistry $types, FindPublishedEntry $entries, BuildEntryPage $entryPage, BuildListPage $lists): View|RedirectResponse
    {
        $type = $types->forPrefix($slug);
        if ($type !== null) {
            if (! $type->archive) {
                throw new NotFoundHttpException;
            }

            return $this->typedView('archive', $type, $lists->type($type, PageNumber::from($request)));
        }
        if (EntryUrl::isReservedPageSlug($slug)) {
            throw new NotFoundHttpException;
        }

        $page = $entries->handle(ContentType::PAGE, $slug);
        if (EntryUrl::isFrontPage($page)) {
            return redirect(SiteUrl::path('/'), 301);
        }

        return $this->entryView($page, $entryPage->handle($page));
    }

    /** An entry of a custom content type at `/{prefix}/{slug}` (task 3.2). */
    public function typeEntry(string $prefix, string $slug, ContentTypeRegistry $types, FindPublishedEntry $entries, BuildEntryPage $entryPage): View
    {
        $type = $types->forPrefix($prefix) ?? throw new NotFoundHttpException;
        $entry = $entries->handle($type, $slug);

        return $this->entryView($entry, $entryPage->handle($entry));
    }

    public function category(Request $request, string $slug, BuildListPage $lists): View
    {
        return view('theme::archive', $lists->term(Taxonomy::CATEGORY, $slug, PageNumber::from($request)));
    }

    public function tag(Request $request, string $slug, BuildListPage $lists): View
    {
        return view('theme::archive', $lists->term(Taxonomy::TAG, $slug, PageNumber::from($request)));
    }

    public function author(Request $request, string $id, BuildListPage $lists, PageCacheTags $tags): View
    {
        // "/author/007" shows author 7, but only "/author/7" is cached.
        if ((string) (int) $id !== $id) {
            $tags->doNotStore();
        }

        return view('theme::archive', $lists->author((int) $id, PageNumber::from($request)));
    }

    public function archive(Request $request, BuildListPage $lists, string $year, ?string $month = null): View
    {
        return view('theme::archive', $lists->date((int) $year, $month === null ? null : (int) $month, PageNumber::from($request)));
    }

    public function search(Request $request, BuildListPage $lists): View
    {
        $query = SearchPublishedEntries::normalize($request->query('q'));

        return view('theme::search', $lists->search($query, PageNumber::from($request)));
    }

    /**
     * The entry's own template when it names one the theme has (`theme::templates.<name>`), then
     * the view for its content type (`theme::entry-<type>`), otherwise `theme::entry`.
     *
     * @param  array<string, mixed>  $data
     */
    private function entryView(Entry $entry, array $data): View
    {
        $template = $entry->template;
        if (is_string($template) && $template !== '' && view()->exists('theme::templates.'.$template)) {
            return view('theme::templates.'.$template, $data);
        }

        return $this->typedView('entry', $entry->contentType(), $data);
    }

    /**
     * `theme::<base>-<type>` when the theme has one for the content type (such as
     * `archive-project`), otherwise `theme::<base>`.
     *
     * @param  'entry'|'archive'  $base
     * @param  array<string, mixed>  $data
     */
    private function typedView(string $base, ContentType $type, array $data): View
    {
        $own = 'theme::'.$base.'-'.$type->name;

        return view(view()->exists($own) ? $own : 'theme::'.$base, $data);
    }
}
