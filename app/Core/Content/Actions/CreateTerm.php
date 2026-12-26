<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\TermTree;
use App\Core\I18n\Locale;
use App\Core\Seo\Actions\SaveSeoMeta;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Adds a term to a taxonomy, last among its siblings. The slug comes from the typed slug or the
 * name (GenerateTermSlug); a concurrent save that took it makes this try again.
 */
final class CreateTerm
{
    private const SLUG_ATTEMPTS = 3;

    public function __construct(
        private readonly GenerateTermSlug $slugs,
        private readonly TermTree $tree,
        private readonly SaveSeoMeta $seo,
        private readonly SaveTermTranslations $translations,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name: string, slug?: string|null, description?: string|null, parent_id?: int|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null}, translations?: list<array{locale: Locale, name: string|null, slug?: string|null, description?: string|null}>}  $data  validated
     *
     * @throws ValidationException when the parent is not allowed
     */
    public function handle(Taxonomy $taxonomy, array $data): Term
    {
        $parentId = $data['parent_id'] ?? null;
        $this->tree->assertValidParent($taxonomy, $parentId);

        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->database->transaction(function () use ($taxonomy, $data, $parentId): Term {
                    $wanted = trim((string) ($data['slug'] ?? ''));
                    $term = Term::query()->create([
                        'taxonomy_id' => $taxonomy->id,
                        'parent_id' => $parentId,
                        'name' => $data['name'],
                        'slug' => $this->slugs->handle($wanted !== '' ? $wanted : $data['name'], (int) $taxonomy->id),
                        'description' => $data['description'] ?? null,
                        'position' => $this->tree->nextPosition($taxonomy, $parentId),
                    ]);
                    $this->seo->handle($term, $data['seo'] ?? []);
                    $this->translations->handle($term, $data['translations'] ?? []);

                    return $term;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::SLUG_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }
}
