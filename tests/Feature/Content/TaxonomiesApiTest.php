<?php

declare(strict_types=1);

use App\Core\Content\Actions\SeedDefaultTaxonomies;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Seo\Models\SeoMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Browser;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seedRoles();
    app(SeedDefaultTaxonomies::class)->handle();
});

const TAXONOMIES = '/api/admin/v1/taxonomies';
const TERMS = '/api/admin/v1/terms';

function termsEditor(): Browser
{
    return signedIn(userWithRole('Editor'), confirmed: false);
}

function categories(): Taxonomy
{
    return Taxonomy::query()->where('key', Taxonomy::CATEGORY)->sole();
}

function tags(): Taxonomy
{
    return Taxonomy::query()->where('key', Taxonomy::TAG)->sole();
}

function category(string $name, ?Term $parent = null, int $position = 0): Term
{
    return Term::factory()->create([
        'taxonomy_id' => categories()->id,
        'parent_id' => $parent?->id,
        'name' => $name,
        'position' => $position,
    ]);
}

/**
 * Each term of a taxonomy as "name:parent name:position", in tree order.
 *
 * @return list<string>
 */
function treeOf(Taxonomy $taxonomy): array
{
    $terms = Term::query()->where('taxonomy_id', $taxonomy->id)->with('parent')->orderBy('parent_id')->orderBy('position')->get();

    return $terms->map(fn (Term $term): string => $term->name.':'.($term->parent->name ?? '-').':'.$term->position)->values()->all();
}

describe('permissions', function (): void {
    it('gives content.terms to Admin and Editor but not to Author', function (): void {
        expect(userWithRole('Admin')->can('create', Term::class))->toBeTrue()
            ->and(userWithRole('Editor')->can('create', Term::class))->toBeTrue()
            ->and(userWithRole('Author')->can('create', Term::class))->toBeFalse();
    });

    it('lets an author read taxonomies and terms but change nothing', function (): void {
        $term = category('خبر');
        $author = signedIn(userWithRole('Author'), confirmed: false);

        $author->json('GET', TAXONOMIES)->assertOk();
        $author->json('GET', TERMS."/{$term->id}")->assertOk();
        $author->json('POST', TAXONOMIES.'/'.categories()->id.'/terms', ['name' => 'x'])->assertForbidden();
        $author->json('PATCH', TERMS."/{$term->id}", ['name' => 'x'])->assertForbidden();
        $author->json('DELETE', TERMS."/{$term->id}")->assertForbidden();
        $author->json('PUT', TAXONOMIES.'/'.categories()->id.'/terms/order', ['terms' => []])->assertForbidden();
        $author->json('POST', TAXONOMIES, ['key' => 'genre', 'name' => 'x', 'hierarchical' => false])->assertForbidden();

        expect($term->refresh()->name)->toBe('خبر');
    });

    it('answers 401 to guests', function (): void {
        $term = category('خبر');

        browser()->json('GET', TAXONOMIES)->assertUnauthorized();
        browser()->json('POST', TAXONOMIES.'/'.categories()->id.'/terms', ['name' => 'x'])->assertUnauthorized();
        browser()->json('PATCH', TERMS."/{$term->id}", ['name' => 'x'])->assertUnauthorized();
    });

    it('answers 404 for a missing term or taxonomy', function (): void {
        termsEditor()->json('GET', TERMS.'/999')->assertNotFound();
        termsEditor()->json('PATCH', TAXONOMIES.'/999', ['name' => 'x'])->assertNotFound();
    });
});

describe('taxonomies', function (): void {
    it('creates a custom taxonomy', function (): void {
        $response = termsEditor()->json('POST', TAXONOMIES, ['key' => 'genre', 'name' => 'ژانر', 'hierarchical' => true])->assertCreated();

        expect($response->json('data'))->toMatchArray(['key' => 'genre', 'name' => 'ژانر', 'hierarchical' => true, 'built_in' => false, 'terms' => []]);
    });

    it('validates a new taxonomy', function (array $body, string $field): void {
        termsEditor()->json('POST', TAXONOMIES, $body)->assertUnprocessable()->assertJsonValidationErrors([$field]);
    })->with([
        'key taken' => [['key' => 'category', 'name' => 'x', 'hierarchical' => false], 'key'],
        'key not a plain identifier' => [['key' => 'Genre Names', 'name' => 'x', 'hierarchical' => false], 'key'],
        'no name' => [['key' => 'genre', 'name' => '', 'hierarchical' => false], 'name'],
        'no hierarchical' => [['key' => 'genre', 'name' => 'x'], 'hierarchical'],
    ]);

    it('renames a taxonomy, built-in ones included, and nothing else', function (): void {
        $response = termsEditor()->json('PATCH', TAXONOMIES.'/'.categories()->id, ['name' => 'موضوع‌ها', 'key' => 'topics', 'hierarchical' => false])->assertOk();

        expect($response->json('data.name'))->toBe('موضوع‌ها')
            ->and(categories()->hierarchical)->toBeTrue()
            ->and(categories()->name)->toBe('موضوع‌ها');
    });

    it('requires a name when renaming', function (): void {
        termsEditor()->json('PATCH', TAXONOMIES.'/'.categories()->id, ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    });

    it('never deletes a built-in taxonomy', function (Closure $taxonomy): void {
        termsEditor()->json('DELETE', TAXONOMIES.'/'.$taxonomy()->id)->assertUnprocessable()->assertJsonValidationErrors(['taxonomy']);

        expect(Taxonomy::query()->count())->toBe(2);
    })->with([
        'categories' => [fn () => categories()],
        'tags' => [fn () => tags()],
    ]);

    it('deletes a custom taxonomy with its terms, their links and their SEO rows', function (): void {
        $genre = Taxonomy::factory()->hierarchical()->create(['key' => 'genre']);
        $term = Term::factory()->create(['taxonomy_id' => $genre->id]);
        $term->seo()->create(['title' => 'عنوان']);
        $entry = Entry::factory()->create();
        $entry->terms()->attach($term);
        $kept = category('خبر');
        $kept->seo()->create(['title' => 'نگه‌داشته']);

        termsEditor()->json('DELETE', TAXONOMIES.'/'.$genre->id)->assertNoContent();

        expect(Taxonomy::query()->whereKey($genre->id)->exists())->toBeFalse()
            ->and(Term::query()->whereKey($term->id)->exists())->toBeFalse()
            ->and(DB::table('entry_term')->count())->toBe(0)
            ->and(SeoMeta::query()->pluck('title')->all())->toBe(['نگه‌داشته'])
            ->and($entry->fresh())->not->toBeNull();
    });

    it('lists terms in tree order: position, then name', function (): void {
        category('ب', null, 1);
        category('الف', null, 1);
        category('ج', null, 0);

        $response = termsEditor()->json('GET', TAXONOMIES)->assertOk();

        $categories = collect((array) $response->json('data'))->firstWhere('key', Taxonomy::CATEGORY);
        expect(array_column($categories['terms'], 'name'))->toBe(['ج', 'الف', 'ب'])
            ->and($categories['built_in'])->toBeTrue()
            ->and($categories['terms'][0])->toHaveKeys(['id', 'name', 'slug', 'parent_id', 'position']);
    });
});

describe('creating terms', function (): void {
    it('adds a term with a Persian slug, last among its siblings', function (): void {
        $news = category('خبر');
        category('اقتصاد', $news, 0);

        $response = termsEditor()->json('POST', TAXONOMIES.'/'.categories()->id.'/terms', [
            'name' => 'بیمه‌های درمانی',
            'parent_id' => $news->id,
            'description' => 'همه چیز درباره بیمه',
        ])->assertCreated();

        expect($response->json('data'))->toMatchArray([
            'name' => 'بیمه‌های درمانی',
            'slug' => 'بیمه-های-درمانی',
            'parent_id' => $news->id,
            'position' => 1,
            'description' => 'همه چیز درباره بیمه',
            'seo' => ['title' => null, 'description' => null, 'canonical' => null, 'robots' => null],
        ]);
    });

    it('makes the slug unique within the taxonomy only', function (): void {
        Term::factory()->create(['taxonomy_id' => tags()->id, 'name' => 'خبر', 'slug' => 'خبر']);
        category('خبر')->update(['slug' => 'خبر']);

        $response = termsEditor()->json('POST', TAXONOMIES.'/'.categories()->id.'/terms', ['name' => 'خبر'])->assertCreated();

        expect($response->json('data.slug'))->toBe('خبر-2');
    });

    it('validates a new term', function (Closure $body, string $field): void {
        termsEditor()->json('POST', TAXONOMIES.'/'.categories()->id.'/terms', $body())
            ->assertUnprocessable()->assertJsonValidationErrors([$field]);
    })->with([
        'no name' => [fn () => ['name' => ''], 'name'],
        'parent in another taxonomy' => [fn () => ['name' => 'x', 'parent_id' => Term::factory()->create(['taxonomy_id' => tags()->id])->id], 'parent_id'],
        'unknown parent' => [fn () => ['name' => 'x', 'parent_id' => 999], 'parent_id'],
        'javascript: canonical' => [fn () => ['name' => 'x', 'seo' => ['canonical' => 'javascript:alert(1)']], 'seo.canonical'],
        'unknown robots value' => [fn () => ['name' => 'x', 'seo' => ['robots' => 'none']], 'seo.robots'],
        'title too long' => [fn () => ['name' => 'x', 'seo' => ['title' => str_repeat('a', 191)]], 'seo.title'],
    ]);

    it('does not nest tags', function (): void {
        $tag = Term::factory()->create(['taxonomy_id' => tags()->id]);

        termsEditor()->json('POST', TAXONOMIES.'/'.tags()->id.'/terms', ['name' => 'x', 'parent_id' => $tag->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['parent_id']);
    });
});

describe('term SEO fields', function (): void {
    it('saves, returns and clears the SEO fields', function (): void {
        $term = category('خبر');
        $browser = termsEditor();

        $browser->json('PATCH', TERMS."/{$term->id}", ['seo' => [
            'title' => 'اخبار روز',
            'description' => 'تازه‌ترین خبرها',
            'canonical' => 'https://example.com/news',
            'robots' => 'noindex,follow',
        ]])->assertOk();

        expect($browser->json('GET', TERMS."/{$term->id}")->assertOk()->json('data.seo'))->toBe([
            'title' => 'اخبار روز',
            'description' => 'تازه‌ترین خبرها',
            'canonical' => 'https://example.com/news',
            'robots' => 'noindex,follow',
        ]);
        $row = SeoMeta::query()->sole();
        expect($row->seoable_type)->toBe(Term::class)->and($row->seoable_id)->toBe($term->id);

        // Only the fields sent change.
        $browser->json('PATCH', TERMS."/{$term->id}", ['seo' => ['title' => 'عنوان تازه']])->assertOk();
        expect(SeoMeta::query()->sole()->description)->toBe('تازه‌ترین خبرها');

        // Emptying every field removes the row.
        $browser->json('PATCH', TERMS."/{$term->id}", ['seo' => ['title' => '', 'description' => null, 'canonical' => null, 'robots' => null]])->assertOk();
        expect(SeoMeta::query()->count())->toBe(0);
    });

    it('saves SEO fields with a new term', function (): void {
        termsEditor()->json('POST', TAXONOMIES.'/'.categories()->id.'/terms', ['name' => 'خبر', 'seo' => ['title' => 'اخبار']])
            ->assertCreated()->assertJsonPath('data.seo.title', 'اخبار');
    });
});

describe('updating terms', function (): void {
    it('keeps the slug when renaming, and makes a new one from an empty slug', function (): void {
        $term = category('خبر');
        $term->update(['slug' => 'news']);
        $browser = termsEditor();

        $browser->json('PATCH', TERMS."/{$term->id}", ['name' => 'اخبار'])->assertOk()->assertJsonPath('data.slug', 'news');
        $browser->json('PATCH', TERMS."/{$term->id}", ['slug' => ''])->assertOk()->assertJsonPath('data.slug', 'اخبار');
    });

    it('moves a term to a new parent, last among its new siblings', function (): void {
        $news = category('خبر');
        category('اقتصاد', $news, 0);
        $sport = category('ورزش', null, 1);

        termsEditor()->json('PATCH', TERMS."/{$sport->id}", ['parent_id' => $news->id])->assertOk()
            ->assertJsonPath('data.parent_id', $news->id)
            ->assertJsonPath('data.position', 1);
    });

    it('refuses to move a term under itself or one of its own children', function (): void {
        $news = category('خبر');
        $economy = category('اقتصاد', $news);
        $banks = category('بانک', $economy);
        $browser = termsEditor();

        $browser->json('PATCH', TERMS."/{$news->id}", ['parent_id' => $banks->id])->assertUnprocessable()->assertJsonValidationErrors(['parent_id']);
        $browser->json('PATCH', TERMS."/{$news->id}", ['parent_id' => $news->id])->assertUnprocessable()->assertJsonValidationErrors(['parent_id']);

        expect($news->refresh()->parent_id)->toBeNull();
    });
});

describe('deleting terms', function (): void {
    it('moves the children of a deleted parent up a level, in order, after its siblings', function (): void {
        $news = category('خبر', null, 0);
        category('ورزش', null, 1);
        category('اقتصاد', $news, 0);
        category('سیاست', $news, 1);
        $entry = Entry::factory()->create();
        $entry->terms()->attach($news);
        $news->seo()->create(['title' => 'x']);

        termsEditor()->json('DELETE', TERMS."/{$news->id}")->assertNoContent();

        expect(treeOf(categories()))->toBe(['ورزش:-:1', 'اقتصاد:-:2', 'سیاست:-:3'])
            ->and(DB::table('entry_term')->count())->toBe(0)
            ->and(SeoMeta::query()->count())->toBe(0);
    });

    it('moves grandchildren up to the deleted term\'s parent', function (): void {
        $news = category('خبر');
        $economy = category('اقتصاد', $news);
        category('بانک', $economy);

        termsEditor()->json('DELETE', TERMS."/{$economy->id}")->assertNoContent();

        expect(treeOf(categories()))->toBe(['خبر:-:0', 'بانک:خبر:0']);
    });
});

describe('ordering', function (): void {
    it('saves the order and the parents of every term', function (): void {
        $news = category('خبر', null, 0);
        $sport = category('ورزش', null, 1);
        $economy = category('اقتصاد', $news, 0);

        termsEditor()->json('PUT', TAXONOMIES.'/'.categories()->id.'/terms/order', ['terms' => [
            ['id' => $sport->id, 'parent_id' => null, 'position' => 0],
            ['id' => $news->id, 'parent_id' => null, 'position' => 1],
            ['id' => $economy->id, 'parent_id' => $sport->id, 'position' => 0],
        ]])->assertNoContent();

        expect(treeOf(categories()))->toBe(['ورزش:-:0', 'خبر:-:1', 'اقتصاد:ورزش:0']);
    });

    it('numbers siblings from 0 in the order given', function (): void {
        $a = category('الف');
        $b = category('ب');

        termsEditor()->json('PUT', TAXONOMIES.'/'.categories()->id.'/terms/order', ['terms' => [
            ['id' => $a->id, 'parent_id' => null, 'position' => 7],
            ['id' => $b->id, 'parent_id' => null, 'position' => 3],
        ]])->assertNoContent();

        expect(treeOf(categories()))->toBe(['ب:-:0', 'الف:-:1']);
    });

    it('refuses an order that puts a term under its own child, and changes nothing', function (): void {
        $news = category('خبر');
        $economy = category('اقتصاد', $news);

        termsEditor()->json('PUT', TAXONOMIES.'/'.categories()->id.'/terms/order', ['terms' => [
            ['id' => $news->id, 'parent_id' => $economy->id, 'position' => 0],
            ['id' => $economy->id, 'parent_id' => $news->id, 'position' => 0],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['terms']);

        expect(treeOf(categories()))->toBe(['خبر:-:0', 'اقتصاد:خبر:0']);
    });

    it('refuses an order with missing, extra or foreign terms', function (Closure $items): void {
        $news = category('خبر');
        category('ورزش');

        termsEditor()->json('PUT', TAXONOMIES.'/'.categories()->id.'/terms/order', ['terms' => $items($news)])
            ->assertUnprocessable()->assertJsonValidationErrors(['terms']);
    })->with([
        'a term missing' => [fn (Term $news) => [['id' => $news->id, 'parent_id' => null, 'position' => 0]]],
        'a term of another taxonomy' => [fn (Term $news) => [
            ['id' => $news->id, 'parent_id' => null, 'position' => 0],
            ['id' => Term::factory()->create(['taxonomy_id' => tags()->id])->id, 'parent_id' => null, 'position' => 1],
        ]],
    ]);

    it('refuses nesting in a taxonomy that does not nest', function (): void {
        $a = Term::factory()->create(['taxonomy_id' => tags()->id]);
        $b = Term::factory()->create(['taxonomy_id' => tags()->id]);

        termsEditor()->json('PUT', TAXONOMIES.'/'.tags()->id.'/terms/order', ['terms' => [
            ['id' => $a->id, 'parent_id' => null, 'position' => 0],
            ['id' => $b->id, 'parent_id' => $a->id, 'position' => 0],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['terms']);
    });

    it('validates the shape of the order', function (): void {
        termsEditor()->json('PUT', TAXONOMIES.'/'.categories()->id.'/terms/order', ['terms' => [['id' => 'x']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['terms.0.id', 'terms.0.parent_id', 'terms.0.position']);
    });
});

it('loads the taxonomy list in two queries', function (): void {
    Term::factory()->count(3)->create(['taxonomy_id' => categories()->id]);
    Term::factory()->count(3)->create(['taxonomy_id' => tags()->id]);
    $browser = termsEditor();

    DB::enableQueryLog();
    $browser->json('GET', TAXONOMIES)->assertOk();
    $queries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], '"taxonomies"') || str_contains($query['query'], '"terms"'));

    expect($queries)->toHaveCount(2);
});
