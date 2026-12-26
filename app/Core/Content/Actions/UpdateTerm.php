<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Events\TermUpdated;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\TermTree;
use App\Core\I18n\Locale;
use App\Core\Seo\Actions\SaveSeoMeta;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Changes a term: name, slug, description, parent and SEO fields; only the given ones. A new
 * name keeps the slug (archive URLs do not move by accident); an empty slug makes one from the
 * name. A new parent puts the term last among its new siblings; moving it under itself or one
 * of its own children is refused (422 on parent_id). TermUpdated carries the old slug when it
 * changed, for the automatic redirect (task 1.17).
 */
final class UpdateTerm
{
    public function __construct(
        private readonly GenerateTermSlug $slugs,
        private readonly TermTree $tree,
        private readonly SaveSeoMeta $seo,
        private readonly SaveTermTranslations $translations,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name?: string, slug?: string|null, description?: string|null, parent_id?: int|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null}, translations?: list<array{locale: Locale, name: string|null, slug?: string|null, description?: string|null}>}  $data  validated
     *
     * @throws ValidationException
     */
    public function handle(Term $term, array $data): Term
    {
        $taxonomy = $term->taxonomy;

        return $this->database->transaction(function () use ($term, $taxonomy, $data): Term {
            if (array_key_exists('parent_id', $data) && $data['parent_id'] !== $term->parent_id) {
                $this->tree->assertValidParent($taxonomy, $data['parent_id'], $term);
                $term->parent_id = $data['parent_id'];
                $term->position = $this->tree->nextPosition($taxonomy, $data['parent_id'], (int) $term->id);
            }
            if (array_key_exists('name', $data)) {
                $term->name = $data['name'];
            }
            if (array_key_exists('description', $data)) {
                $term->description = $data['description'];
            }
            $previousSlug = $term->slug;
            if (array_key_exists('slug', $data)) {
                $wanted = trim((string) $data['slug']);
                $term->slug = $this->slugs->handle($wanted !== '' ? $wanted : $term->name, (int) $term->taxonomy_id, (int) $term->id);
            }
            $term->save();

            if (array_key_exists('seo', $data)) {
                $this->seo->handle($term, $data['seo']);
            }
            $this->translations->handle($term, $data['translations'] ?? []);

            TermUpdated::dispatch($term, $term->wasChanged('slug') ? $previousSlug : null);

            return $term;
        });
    }
}
