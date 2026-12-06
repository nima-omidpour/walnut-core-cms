<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\Site\Support\PublicPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Public search over published pages and posts: every word must appear in the title or the
 * excerpt. The words are bound parameters with LIKE wildcards escaped (docs/07). Searching the
 * body text needs the search index, which comes with the search task; until then title and
 * excerpt are what is matched.
 */
final class SearchPublishedEntries
{
    public const MAX_LENGTH = 100;

    private const MAX_WORDS = 6;

    public function __construct(
        private readonly ListPublishedPosts $posts,
        private readonly ContentTypeRegistry $types,
    ) {}

    /** The search text as used: trimmed, whitespace collapsed, at most MAX_LENGTH characters. */
    public static function normalize(mixed $query): string
    {
        if (! is_string($query)) {
            return '';
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', $query));

        return mb_substr($text, 0, self::MAX_LENGTH, 'UTF-8');
    }

    /**
     * @return LengthAwarePaginator<int, Entry>
     */
    public function handle(string $query, int $page): LengthAwarePaginator
    {
        $words = array_slice(array_values(array_filter(explode(' ', $query), fn (string $word): bool => $word !== '')), 0, self::MAX_WORDS);

        $builder = ListPublishedPosts::visible()
            // Content types can opt out of the search (task 3.2).
            ->whereIn('type', $this->types->searchableNames())
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '\\%_').'%';
            $builder->where(function (Builder $where) use ($like): void {
                $where->where('title', 'like', $like)->orWhere('excerpt', 'like', $like);
            });
        }

        return PublicPaginator::paginate($builder, $this->posts->perPage(), $page);
    }
}
