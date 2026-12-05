<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Site\Support\PublicPaginator;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * One page of published posts in the site's language, newest first, for the blog, the home page
 * and the category, tag, author and date archives. Drafts, scheduled and trashed posts never
 * appear. The author is loaded with the page (no N+1).
 */
final class ListPublishedPosts
{
    public function __construct(private readonly SettingsManager $settings) {}

    /**
     * @param  (Closure(Builder<Entry>): mixed)|null  $filter  narrows the list (a term, an author, a date range)
     * @return LengthAwarePaginator<int, Entry>
     */
    public function handle(int $page, ?Closure $filter = null): LengthAwarePaginator
    {
        $query = self::visible()
            ->ofType(EntryType::Post)
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($filter !== null) {
            $filter($query);
        }

        return PublicPaginator::paginate($query, $this->perPage(), $page);
    }

    /**
     * Published entries in the site's language: the base of every public query.
     *
     * @return Builder<Entry>
     */
    public static function visible(): Builder
    {
        return Entry::query()->published()->where('locale', app()->getLocale());
    }

    public function perPage(): int
    {
        $perPage = $this->settings->get(ReadingSettings::name(), 'posts_per_page');

        return is_int($perPage) ? max(1, min(50, $perPage)) : 10;
    }
}
