<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use Illuminate\Validation\ValidationException;

/**
 * The tree rules of a taxonomy's terms (ADR 0006): a parent must be in the same taxonomy, only
 * hierarchical taxonomies nest, and a term can never sit under itself or one of its own
 * descendants. Refusals are 422 on the given field.
 */
final class TermTree
{
    /**
     * @throws ValidationException
     */
    public function assertValidParent(Taxonomy $taxonomy, ?int $parentId, ?Term $term = null, string $field = 'parent_id'): void
    {
        if ($parentId === null) {
            return;
        }
        if (! $taxonomy->hierarchical) {
            throw ValidationException::withMessages([$field => __('Terms of this taxonomy cannot be nested.')]);
        }

        $parents = $this->parents($taxonomy);
        if (! array_key_exists($parentId, $parents)) {
            throw ValidationException::withMessages([$field => __('The parent must be a term of the same taxonomy.')]);
        }
        if ($term !== null && $this->isWithin($parentId, (int) $term->id, $parents)) {
            throw ValidationException::withMessages([$field => __('A term cannot be moved under itself or one of its own children.')]);
        }
    }

    /**
     * Each term's parent, by term id, for one taxonomy.
     *
     * @return array<int, int|null>
     */
    public function parents(Taxonomy $taxonomy): array
    {
        $parents = [];
        foreach (Term::query()->where('taxonomy_id', $taxonomy->id)->get(['id', 'parent_id']) as $row) {
            $parents[(int) $row->id] = $row->parent_id === null ? null : (int) $row->parent_id;
        }

        return $parents;
    }

    /**
     * Whether `$node` is `$ancestor` or lies anywhere below it. Stops on a loop instead of
     * running forever, and counts a loop as "within".
     *
     * @param  array<int, int|null>  $parents
     */
    public function isWithin(int $node, int $ancestor, array $parents): bool
    {
        $seen = [];
        for ($current = $node; $current !== null; $current = $parents[$current] ?? null) {
            if ($current === $ancestor || isset($seen[$current])) {
                return true;
            }
            $seen[$current] = true;
        }

        return false;
    }

    /** The position after the last sibling under `$parentId`, so a new or moved term goes last. */
    public function nextPosition(Taxonomy $taxonomy, ?int $parentId, ?int $ignoreId = null): int
    {
        $last = Term::query()
            ->where('taxonomy_id', $taxonomy->id)
            ->where('parent_id', $parentId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->max('position');

        return $last === null ? 0 : (int) $last + 1;
    }
}
