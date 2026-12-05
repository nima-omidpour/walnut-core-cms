<?php

declare(strict_types=1);

namespace App\Core\Site\Http\Controllers;

use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Support\EntryUrl;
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
        $post = $entries->handle(EntryType::Post, $slug);

        return $this->entryView($post, $entryPage->handle($post));
    }

    /** A page at `/{slug}`; the front page's own address redirects to `/`. */
    public function page(string $slug, FindPublishedEntry $entries, BuildEntryPage $entryPage): View|RedirectResponse
    {
        if (EntryUrl::isReservedPageSlug($slug)) {
            throw new NotFoundHttpException;
        }

        $page = $entries->handle(EntryType::Page, $slug);
        if (EntryUrl::isFrontPage($page)) {
            return redirect('/', 301);
        }

        return $this->entryView($page, $entryPage->handle($page));
    }

    public function category(Request $request, string $slug, BuildListPage $lists): View
    {
        return view('theme::archive', $lists->term(Taxonomy::CATEGORY, $slug, PageNumber::from($request)));
    }

    public function tag(Request $request, string $slug, BuildListPage $lists): View
    {
        return view('theme::archive', $lists->term(Taxonomy::TAG, $slug, PageNumber::from($request)));
    }

    public function author(Request $request, string $id, BuildListPage $lists): View
    {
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
     * The entry's own template when it names one the theme has (`theme::templates.<name>`),
     * otherwise `theme::entry`.
     *
     * @param  array<string, mixed>  $data
     */
    private function entryView(Entry $entry, array $data): View
    {
        $template = $entry->template;
        $view = is_string($template) && $template !== '' && view()->exists('theme::templates.'.$template)
            ? 'theme::templates.'.$template
            : 'theme::entry';

        return view($view, $data);
    }
}
