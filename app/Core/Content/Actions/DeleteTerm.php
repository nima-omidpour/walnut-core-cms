<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Events\TermDeleted;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\TermTree;
use App\Core\Seo\Actions\SaveSeoMeta;
use Illuminate\Database\ConnectionInterface;

/**
 * Deletes a term for good. Its children move up a level: they take the deleted term's parent
 * and go last among their new siblings, in their old order. Entries keep everything but the
 * deleted term (its entry_term rows go with it), and its SEO row is removed.
 */
final class DeleteTerm
{
    public function __construct(
        private readonly TermTree $tree,
        private readonly SaveSeoMeta $seo,
        private readonly ConnectionInterface $database,
    ) {}

    public function handle(Term $term): void
    {
        $this->database->transaction(function () use ($term): void {
            $taxonomy = $term->taxonomy;
            $parentId = $term->parent_id;
            $next = $this->tree->nextPosition($taxonomy, $parentId, (int) $term->id);

            $children = Term::query()
                ->where('parent_id', $term->id)
                ->orderBy('position')
                ->orderBy('id')
                ->get();
            foreach ($children as $child) {
                $child->parent_id = $parentId;
                $child->position = $next++;
                $child->save();
            }

            $this->seo->forget($term);
            $term->delete();

            TermDeleted::dispatch($term);
        });
    }
}
