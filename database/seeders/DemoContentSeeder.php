<?php

namespace Database\Seeders;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Sample pages, posts, categories and tags for local development:
 * `php artisan db:seed --class=DemoContentSeeder`. Not part of DatabaseSeeder, and refuses to
 * run in production.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoContentSeeder adds sample content and does not run in production.');
        }

        $this->call(ContentSeeder::class);

        $author = User::query()->orderBy('id')->first() ?? User::factory()->create();

        $news = Term::factory()->category()->create(['name' => 'اخبار', 'slug' => 'news-'.uniqid()]);
        $guides = Term::factory()->category()->create(['name' => 'راهنما', 'slug' => 'guides-'.uniqid()]);
        Term::factory()->category()->childOf($guides)->create(['name' => 'بیمه', 'slug' => 'insurance-'.uniqid()]);
        $tags = Term::factory()->tag()->count(4)->create();

        $about = Entry::factory()->page()->published()->for($author, 'author')->create(['title' => 'درباره ما']);
        Entry::factory()->childOf($about)->published()->for($author, 'author')->create(['title' => 'تیم ما']);
        Entry::factory()->page()->published()->for($author, 'author')->create(['title' => 'تماس با ما']);

        Entry::factory()->post()->published()->count(8)->for($author, 'author')->create()
            ->each(fn (Entry $post) => $post->terms()->attach([$news->id, $tags->random()->id]));
        Entry::factory()->post()->draft()->count(3)->for($author, 'author')->create();
        Entry::factory()->post()->pending()->for($author, 'author')->create();
        Entry::factory()->post()->scheduled()->for($author, 'author')->create();
    }
}
