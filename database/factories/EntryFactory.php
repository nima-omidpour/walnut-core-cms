<?php

namespace Database\Factories;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A draft post by default. States: page(), post(), draft(), pending(), scheduled(), published(),
 * inLocale(), childOf().
 *
 * @extends Factory<Entry>
 */
class EntryFactory extends Factory
{
    protected $model = Entry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ContentType::POST,
            'locale' => Locale::Fa,
            'title' => fake()->sentence(4),
            // Unique per (type, locale); latin keeps factory slugs valid before task 1.2 exists.
            'slug' => fake()->unique()->slug(3),
            'status' => EntryStatus::Draft,
            'content' => [],
            'fields' => null,
            'excerpt' => fake()->optional()->sentence(12),
            'author_id' => User::factory(),
            'parent_id' => null,
            'template' => null,
            'published_at' => null,
        ];
    }

    public function page(): static
    {
        return $this->state(['type' => ContentType::PAGE]);
    }

    public function post(): static
    {
        return $this->state(['type' => ContentType::POST]);
    }

    public function draft(): static
    {
        return $this->state(['status' => EntryStatus::Draft, 'published_at' => null]);
    }

    public function pending(): static
    {
        return $this->state(['status' => EntryStatus::Pending, 'published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state([
            'status' => EntryStatus::Scheduled,
            'published_at' => now()->addDays(fake()->numberBetween(1, 30)),
        ]);
    }

    public function published(): static
    {
        return $this->state([
            'status' => EntryStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 365)),
        ]);
    }

    public function inLocale(Locale $locale): static
    {
        return $this->state(['locale' => $locale]);
    }

    public function childOf(Entry $parent): static
    {
        return $this->state(['type' => $parent->type, 'locale' => $parent->locale, 'parent_id' => $parent->id]);
    }
}
