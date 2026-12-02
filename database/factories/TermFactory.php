<?php

namespace Database\Factories;

use App\Core\Content\Actions\SeedDefaultTaxonomies;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A term in a new custom taxonomy by default; category() and tag() put it in the built-in ones.
 *
 * @extends Factory<Term>
 */
class TermFactory extends Factory
{
    protected $model = Term::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taxonomy_id' => Taxonomy::factory(),
            'parent_id' => null,
            'name' => fake()->words(2, true),
            'slug' => fake()->unique()->slug(2),
            'description' => null,
        ];
    }

    public function category(): static
    {
        return $this->state(fn (): array => ['taxonomy_id' => self::builtIn(Taxonomy::CATEGORY)->id]);
    }

    public function tag(): static
    {
        return $this->state(fn (): array => ['taxonomy_id' => self::builtIn(Taxonomy::TAG)->id]);
    }

    public function childOf(Term $parent): static
    {
        return $this->state(['taxonomy_id' => $parent->taxonomy_id, 'parent_id' => $parent->id]);
    }

    private static function builtIn(string $key): Taxonomy
    {
        app(SeedDefaultTaxonomies::class)->handle();

        return Taxonomy::query()->where('key', $key)->firstOrFail();
    }
}
