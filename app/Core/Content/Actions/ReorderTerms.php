<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\TermTree;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Saves the arrangement of a taxonomy's terms after a drag and drop: every term of the taxonomy
 * once, with its parent and its position among its siblings. Checked as a whole before anything
 * is written: no unknown or missing terms, parents from the same taxonomy, nesting only in
 * hierarchical taxonomies, and no term under itself or its own children. Errors are 422 on
 * `terms`. Positions are stored as 0, 1, 2... in the order given.
 */
final class ReorderTerms
{
    public function __construct(
        private readonly TermTree $tree,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  list<array{id: int, parent_id: int|null, position: int}>  $items  validated
     *
     * @throws ValidationException
     */
    public function handle(Taxonomy $taxonomy, array $items): void
    {
        $this->database->transaction(function () use ($taxonomy, $items): void {
            // Locked, so two editors dragging at once take turns.
            $current = Term::query()->where('taxonomy_id', $taxonomy->id)->lockForUpdate()->pluck('id')->map(fn ($id): int => (int) $id)->all();

            $given = array_map(fn (array $item): int => $item['id'], $items);
            sort($current);
            $sorted = $given;
            sort($sorted);
            if ($sorted !== $current) {
                throw ValidationException::withMessages(['terms' => __('Send every term of this taxonomy exactly once.')]);
            }

            $parents = [];
            foreach ($items as $item) {
                $parents[$item['id']] = $item['parent_id'];
            }
            foreach ($items as $item) {
                $parent = $item['parent_id'];
                if ($parent === null) {
                    continue;
                }
                if (! $taxonomy->hierarchical) {
                    throw ValidationException::withMessages(['terms' => __('Terms of this taxonomy cannot be nested.')]);
                }
                if (! array_key_exists($parent, $parents)) {
                    throw ValidationException::withMessages(['terms' => __('The parent must be a term of the same taxonomy.')]);
                }
                if ($this->tree->isWithin($parent, $item['id'], $parents)) {
                    throw ValidationException::withMessages(['terms' => __('A term cannot be moved under itself or one of its own children.')]);
                }
            }

            // Siblings in the order given by their positions, then numbered from 0.
            $groups = [];
            foreach ($items as $index => $item) {
                $groups[$item['parent_id'] ?? 0][] = ['id' => $item['id'], 'position' => $item['position'], 'index' => $index];
            }
            foreach ($groups as $parentKey => $siblings) {
                usort($siblings, fn (array $a, array $b): int => [$a['position'], $a['index']] <=> [$b['position'], $b['index']]);
                foreach ($siblings as $position => $sibling) {
                    Term::query()->whereKey($sibling['id'])->update([
                        'parent_id' => $parentKey === 0 ? null : $parentKey,
                        'position' => $position,
                    ]);
                }
            }
        });
    }
}
