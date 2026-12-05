<?php

declare(strict_types=1);

namespace App\Core\Redirects\Support;

use App\Core\Redirects\Models\Redirect;
use Illuminate\Database\Eloquent\Builder;

/**
 * The redirects that matter for a save, held in memory: which paths are redirected, and which
 * redirects lead to each path of this site. It answers whether a new redirect would duplicate
 * another, loop, or make a chain longer than one hop (docs/07). A single save loads only the
 * redirects around its paths; the CSV import loads all of them once and updates the index row by
 * row, so the file is checked without a query per line.
 */
final class RedirectIndex
{
    /** @var array<string, string> from path => to */
    private array $targets = [];

    /** @var array<string, array<string, true>> local target path => from paths leading there */
    private array $sources = [];

    /** Every redirect. */
    public static function all(): self
    {
        $index = new self;
        Redirect::query()->select(['from_path', 'to_path'])->orderBy('id')
            ->each(fn (Redirect $redirect) => $index->put($redirect->from_path, $redirect->to_path));

        return $index;
    }

    /** The redirects from `$from` or from `$targetKey`, and those leading to `$from`. */
    public static function around(string $from, ?string $targetKey): self
    {
        $like = addcslashes($from, '%_\\');
        $index = new self;
        Redirect::query()->select(['from_path', 'to_path'])
            ->where(fn (Builder $query) => $query
                ->whereIn('from_path', array_values(array_filter([$from, $targetKey])))
                ->orWhere('to_path', $from)
                ->orWhere('to_path', 'like', $like.'?%')
                ->orWhere('to_path', 'like', $like.'#%'))
            ->get()
            ->each(fn (Redirect $redirect) => $index->put($redirect->from_path, $redirect->to_path));

        return $index;
    }

    public function has(string $from): bool
    {
        return isset($this->targets[$from]);
    }

    public function put(string $from, string $to): void
    {
        $this->forget($from);
        $this->targets[$from] = $to;
        $key = RedirectPath::localKey($to);
        if ($key !== null) {
            $this->sources[$key][$from] = true;
        }
    }

    public function forget(string $from): void
    {
        if (! isset($this->targets[$from])) {
            return;
        }
        $key = RedirectPath::localKey($this->targets[$from]);
        if ($key !== null) {
            unset($this->sources[$key][$from]);
        }
        unset($this->targets[$from]);
    }

    /**
     * What is wrong with redirecting `$from` to `$to`, keyed by field (`from_path`, `to_path`).
     * `$replacing` is the from path of the redirect being changed (or overwritten), which may
     * keep its own path.
     *
     * @return array<string, string>
     */
    public function problems(string $from, string $to, ?string $replacing): array
    {
        $problems = [];
        if ($from !== $replacing && $this->has($from)) {
            $problems['from_path'] = __('This address already has a redirect.');
        }

        $key = RedirectPath::localKey($to);
        if ($key === $from) {
            $problems['to_path'] = __('An address cannot redirect to itself.');
        } elseif ($key !== null && $key !== $replacing && $this->has($key)) {
            $problems['to_path'] = __('That address is redirected too. Point to its final address instead.');
        }

        $leadingHere = array_diff(array_keys($this->sources[$from] ?? []), [$replacing]);
        if ($leadingHere !== [] && ! isset($problems['from_path'])) {
            $problems['from_path'] = __('Other redirects lead to this address, so it cannot redirect as well.');
        }

        return $problems;
    }
}
