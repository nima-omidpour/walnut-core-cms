<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Site\Support\PublicPaginator;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * One page of published posts in the site's language, newest first, for the blog, the home page
 * and the category, tag, author and date archives; or of a custom content type's entries for its
 * archive (task 3.2). Drafts, scheduled and trashed entries never appear. The author is loaded
 * with the page (no N+1).
 */
final class ListPublishedPosts
{
    public function __construct(private readonly SettingsManager $settings) {}

    /**
     * @param  (Closure(Builder<Entry>): mixed)|null  $filter  narrows the list (a term, an author, a date range)
     * @return LengthAwarePaginator<int, Entry>
     */
    public function handle(int $page, ?Closure $filter = null, ContentType|string $type = ContentType::POST): LengthAwarePaginator
    {
        $query = self::visible()
            ->ofType($type)
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($filter !== null) {
            $filter($query);
        }

        return PublicPaginator::paginate($query, $this->perPage(), $page);
    }

    /**
     * Published entries of a registered content type in the site's language: the base of every
     * public query. Entries of a switched-off module's type are never shown.
     *
     * @return Builder<Entry>
     */
    public static function visible(): Builder
    {
        return self::constrain(Entry::query());
    }

    /**
     * The rules of {@see visible()} on an existing query (Scout builds the search's own).
     *
     * @param  Builder<Entry>  $query
     * @return Builder<Entry>
     */
    public static function constrain(Builder $query): Builder
    {
        return $query->published()->ofRegisteredType()->where('locale', app()->getLocale());
    }

    public function perPage(): int
    {
        $perPage = $this->settings->get(ReadingSettings::name(), 'posts_per_page');

        return is_int($perPage) ? max(1, min(50, $perPage)) : 10;
    }
}
