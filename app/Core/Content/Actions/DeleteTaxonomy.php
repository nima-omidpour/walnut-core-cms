<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Seo\Models\SeoMeta;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a custom taxonomy with all its terms (ADR 0006); entries keep everything else. The
 * built-in categories and tags are never deleted (422 on `taxonomy`). Term SEO rows have no
 * foreign key, so they are removed here.
 */
final class DeleteTaxonomy
{
    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @throws ValidationException for a built-in taxonomy
     */
    public function handle(Taxonomy $taxonomy): void
    {
        if ($taxonomy->isBuiltIn()) {
            throw ValidationException::withMessages(['taxonomy' => __('Built-in categories and tags cannot be deleted. You can rename them.')]);
        }

        $this->database->transaction(function () use ($taxonomy): void {
            SeoMeta::query()
                ->where('seoable_type', (new Term)->getMorphClass())
                ->whereIn('seoable_id', Term::query()->where('taxonomy_id', $taxonomy->id)->select('id'))
                ->delete();
            // Terms go with their taxonomy (foreign key), and entry_term rows with the terms.
            $taxonomy->delete();
        });
    }
}
