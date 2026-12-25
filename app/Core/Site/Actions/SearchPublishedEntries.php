<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\SearchNormalizer;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\Site\Support\PublicPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Public search over published entries (task 3.5, ADR 0014): every word of the query, in its
 * Persian-normalised form, must appear in the entry's search text; newest first.
 *
 * Through Laravel Scout with the database driver, MySQL and MariaDB use the FULLTEXT index
 * (boolean mode, each word required and matched as a prefix). Words shorter than the index's
 * minimum, and databases without FULLTEXT (SQLite in development), use LIKE. The normaliser
 * leaves only letters and digits, so no search operator or LIKE wildcard gets through.
 */
final class SearchPublishedEntries
{
    public const MAX_LENGTH = 100;

    private const MAX_WORDS = 6;

    /** InnoDB's default `innodb_ft_min_token_size`: shorter words are not in the index. */
    private const MIN_INDEXED = 3;

    public function __construct(
        private readonly ListPublishedPosts $posts,
        private readonly ContentTypeRegistry $types,
        private readonly SearchNormalizer $normalizer,
    ) {}

    /** The search text as shown: trimmed, whitespace collapsed, at most MAX_LENGTH characters. */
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
        $words = $this->normalizer->words($query, self::MAX_WORDS);
        $driver = config('scout.driver');
        $fullText = in_array((new Entry)->getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
        $indexed = array_values(array_filter($words, fn (string $word): bool => mb_strlen($word, 'UTF-8') >= self::MIN_INDEXED));

        if ($words === [] || ($driver === 'database' && (! $fullText || $indexed === []))) {
            $builder = $this->constrain(Entry::query(), $words)
                ->orderByDesc('published_at')
                ->orderByDesc('id');

            // A query without a single letter or digit matches nothing.
            if ($words === []) {
                $builder->whereKey([]);
            }

            return PublicPaginator::paginate($builder, $this->posts->perPage(), $page, ['q' => $query]);
        }

        // The database driver gets a boolean query; the short words are added as LIKE.
        $database = $driver === 'database';
        $text = $database
            ? implode(' ', array_map(fn (string $word): string => '+'.$word.'*', $indexed))
            : implode(' ', $words);
        $likes = $database ? array_values(array_diff($words, $indexed)) : [];

        $results = Entry::search($text)
            ->query(fn (Builder $builder) => $this->constrain($builder, $likes))
            ->orderBy('published_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($this->posts->perPage(), 'page', $page);

        if ($page > 1 && $page > $results->lastPage()) {
            throw new NotFoundHttpException;
        }

        // Scout adds its own `query` parameter to page links; the site's address uses `q`.
        return (new Paginator($results->items(), $results->total(), $results->perPage(), $page, [
            'path' => PublicPaginator::path(),
        ]))->appends(['q' => $query]);
    }

    /**
     * Only what visitors may see, containing each of the words.
     *
     * @param  Builder<Entry>  $builder
     * @param  list<string>  $words
     * @return Builder<Entry>
     */
    private function constrain(Builder $builder, array $words): Builder
    {
        ListPublishedPosts::constrain($builder)
            // Content types can opt out of the search (task 3.2).
            ->whereIn('type', $this->types->searchableNames())
            ->with('author:id,name');

        foreach ($words as $word) {
            $builder->where('search_text', 'like', '%'.$word.'%');
        }

        return $builder;
    }
}
