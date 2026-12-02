<?php

namespace Database\Factories;

use App\Core\Content\Models\Taxonomy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A custom taxonomy. For the built-in ones use TermFactory::category() / tag(), which reuse
 * the seeded rows.
 *
 * @extends Factory<Taxonomy>
 */
class TaxonomyFactory extends Factory
{
    protected $model = Taxonomy::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->lexify('custom_??????'),
            'name' => fake()->words(2, true),
            'hierarchical' => false,
        ];
    }

    public function hierarchical(): static
    {
        return $this->state(['hierarchical' => true]);
    }
}
