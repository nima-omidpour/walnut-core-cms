<?php

declare(strict_types=1);

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

describe('factories', function (): void {
    it('make a valid draft post by default', function (): void {
        $entry = Entry::factory()->create()->refresh();

        expect($entry->type)->toBe(ContentType::POST)
            ->and($entry->status)->toBe(EntryStatus::Draft)
            ->and($entry->locale)->toBe(Locale::Fa)
            ->and($entry->title)->not->toBe('')
            ->and($entry->slug)->toMatch('/^[a-z0-9-]+$/')
            ->and($entry->content)->toBe([])
            ->and($entry->published_at)->toBeNull()
            ->and($entry->author_id)->not->toBeNull()
            ->and($entry->deleted_at)->toBeNull();
    });

    it('have a state for each type and status', function (): void {
        $this->freezeTime();

        $page = Entry::factory()->page()->create();
        $pending = Entry::factory()->pending()->create();
        $scheduled = Entry::factory()->scheduled()->create();
        $published = Entry::factory()->published()->create();

        expect($page->type)->toBe(ContentType::PAGE)
            ->and($pending->status)->toBe(EntryStatus::Pending)
            ->and($pending->published_at)->toBeNull()
            ->and($scheduled->status)->toBe(EntryStatus::Scheduled)
            ->and($scheduled->published_at?->isFuture())->toBeTrue()
            ->and($published->status)->toBe(EntryStatus::Published)
            ->and($published->published_at?->isPast())->toBeTrue();
    });

    it('make many entries without slug clashes', function (): void {
        Entry::factory()->count(50)->create();

        expect(Entry::query()->distinct()->count('slug'))->toBe(50);
    });

    it('make terms in the built-in taxonomies and nested ones', function (): void {
        $guides = Term::factory()->category()->create();
        $child = Term::factory()->childOf($guides)->create();
        $tag = Term::factory()->tag()->create();

        expect($guides->taxonomy_id)->toBe(Taxonomy::query()->where('key', Taxonomy::CATEGORY)->value('id'))
            ->and($child->parent_id)->toBe($guides->id)
            ->and($child->taxonomy_id)->toBe($guides->taxonomy_id)
            ->and($tag->taxonomy_id)->toBe(Taxonomy::query()->where('key', Taxonomy::TAG)->value('id'));
    });
});

describe('enums', function (): void {
    it('stores enums as their string values', function (): void {
        $entry = Entry::factory()->page()->published()->inLocale(Locale::En)->create();

        $row = DB::table('entries')->where('id', $entry->id)->first();

        expect($row?->type)->toBe('page')
            ->and($row?->status)->toBe('published')
            ->and($row?->locale)->toBe('en');
    });

    it('casts string values back to enums', function (): void {
        $entry = Entry::factory()->create(['type' => 'page', 'status' => 'scheduled', 'locale' => 'en'])->refresh();

        expect($entry->type)->toBe(ContentType::PAGE)
            ->and($entry->status)->toBe(EntryStatus::Scheduled)
            ->and($entry->locale)->toBe(Locale::En);
    });

    it('rejects a value that is not a case', function (): void {
        expect(fn () => Entry::factory()->create(['status' => 'archived']))->toThrow(ValueError::class);
    });

    it('defaults new entries to a Persian draft', function (): void {
        $entry = Entry::query()->create(['type' => ContentType::POST, 'title' => 'سلام', 'slug' => 'salam']);

        expect($entry->refresh()->status)->toBe(EntryStatus::Draft)
            ->and($entry->locale)->toBe(Locale::Fa);
    });

    it('keeps content and fields as JSON arrays', function (): void {
        $blocks = [['type' => 'paragraph', 'data' => ['text' => 'متن نمونه']]];
        $entry = Entry::factory()->create(['content' => $blocks, 'fields' => ['price_hint' => 'بزودی']]);

        expect($entry->refresh()->content)->toBe($blocks)
            ->and($entry->fields)->toBe(['price_hint' => 'بزودی']);
    });
});

describe('slugs', function (): void {
    it('are unique per type and locale', function (): void {
        Entry::factory()->post()->create(['slug' => 'about']);

        expect(fn () => Entry::factory()->post()->create(['slug' => 'about']))
            ->toThrow(UniqueConstraintViolationException::class);
    });

    it('may repeat across types and locales', function (): void {
        Entry::factory()->post()->create(['slug' => 'about']);
        Entry::factory()->page()->create(['slug' => 'about']);
        Entry::factory()->post()->inLocale(Locale::En)->create(['slug' => 'about']);

        expect(Entry::query()->where('slug', 'about')->count())->toBe(3);
    });

    it('stay taken by a trashed entry, so it can be restored', function (): void {
        Entry::factory()->post()->create(['slug' => 'about'])->delete();

        expect(fn () => Entry::factory()->post()->create(['slug' => 'about']))
            ->toThrow(UniqueConstraintViolationException::class);
    });

    it('are unique within a taxonomy, not across taxonomies', function (): void {
        Term::factory()->category()->create(['slug' => 'news']);
        Term::factory()->tag()->create(['slug' => 'news']);

        expect(fn () => Term::factory()->category()->create(['slug' => 'news']))
            ->toThrow(UniqueConstraintViolationException::class);
    });
});

describe('soft deletes', function (): void {
    it('trash an entry, hide it from queries and restore it as it was', function (): void {
        $entry = Entry::factory()->published()->create();
        $status = $entry->status;

        $entry->delete();

        expect(Entry::query()->find($entry->id))->toBeNull()
            ->and(Entry::withTrashed()->find($entry->id)?->trashed())->toBeTrue()
            ->and(Entry::onlyTrashed()->count())->toBe(1);

        $entry->restore();

        expect(Entry::query()->find($entry->id)?->status)->toBe($status)
            ->and(Entry::onlyTrashed()->count())->toBe(0);
    });

    it('keep term links while trashed and drop them on permanent delete', function (): void {
        $entry = Entry::factory()->create();
        $entry->terms()->attach(Term::factory()->tag()->create());

        $entry->delete();
        expect(DB::table('entry_term')->where('entry_id', $entry->id)->count())->toBe(1);

        $entry->forceDelete();
        expect(DB::table('entry_term')->where('entry_id', $entry->id)->count())->toBe(0);
    });
});

describe('relations', function (): void {
    it('link an entry to its author', function (): void {
        $author = User::factory()->create();
        $entry = Entry::factory()->for($author, 'author')->create();

        expect($entry->load('author')->author?->is($author))->toBeTrue();
    });

    it('keep entries when their author is deleted', function (): void {
        $entry = Entry::factory()->create();

        User::query()->whereKey($entry->author_id)->delete();

        expect($entry->refresh()->author_id)->toBeNull();
    });

    it('nest pages through parent and children', function (): void {
        $about = Entry::factory()->page()->create();
        $team = Entry::factory()->childOf($about)->create();

        expect($team->load('parent')->parent?->is($about))->toBeTrue()
            ->and($about->load('children')->children->modelKeys())->toBe([$team->id]);
    });

    it('detach children when the parent is permanently deleted', function (): void {
        $about = Entry::factory()->page()->create();
        $team = Entry::factory()->childOf($about)->create();

        $about->forceDelete();

        expect($team->refresh()->parent_id)->toBeNull();
    });

    it('connect entries and terms both ways', function (): void {
        $entry = Entry::factory()->create();
        $news = Term::factory()->category()->create();
        $tag = Term::factory()->tag()->create();

        $entry->terms()->attach([$news->id, $tag->id]);

        expect($entry->load('terms')->terms->modelKeys())->toEqualCanonicalizing([$news->id, $tag->id])
            ->and($news->load('entries')->entries->modelKeys())->toBe([$entry->id])
            ->and($news->load('taxonomy')->taxonomy?->key)->toBe(Taxonomy::CATEGORY);
    });

    it('nest terms and remove them with their taxonomy', function (): void {
        $taxonomy = Taxonomy::factory()->hierarchical()->create();
        $parent = Term::factory()->for($taxonomy)->create();
        $child = Term::factory()->childOf($parent)->create();

        expect($parent->load('children')->children->modelKeys())->toBe([$child->id])
            ->and($taxonomy->load('terms')->terms)->toHaveCount(2);

        $taxonomy->delete();

        expect(Term::query()->count())->toBe(0);
    });

    it('refuse lazy loading, so N+1 queries are caught in tests', function (): void {
        Entry::factory()->count(2)->create();

        $entries = Entry::query()->get();

        expect(fn () => $entries->first()?->author)->toThrow(LazyLoadingViolationException::class);
    });
});

describe('scopes', function (): void {
    it('find entries of one type', function (): void {
        Entry::factory()->page()->count(2)->create();
        Entry::factory()->post()->create();

        expect(Entry::query()->ofType(ContentType::PAGE)->count())->toBe(2);
    });

    it('find only entries that are public now', function (): void {
        $this->freezeTime();
        $public = Entry::factory()->published()->create();
        Entry::factory()->draft()->create();
        Entry::factory()->scheduled()->create();
        Entry::factory()->create(['status' => EntryStatus::Published, 'published_at' => now()->addHour()]);
        Entry::factory()->published()->create()->delete();

        expect(Entry::query()->published()->pluck('id')->all())->toBe([$public->id])
            ->and($public->isPublished())->toBeTrue();
    });
});

describe('seeders', function (): void {
    it('create the built-in taxonomies, and running again changes nothing', function (): void {
        $this->seed(ContentSeeder::class);
        Taxonomy::query()->where('key', Taxonomy::TAG)->update(['name' => 'Renamed']);
        $this->seed(ContentSeeder::class);

        expect(Taxonomy::query()->orderBy('key')->get(['key', 'hierarchical', 'name'])->toArray())->toBe([
            ['key' => 'category', 'hierarchical' => true, 'name' => 'دسته‌ها'],
            ['key' => 'tag', 'hierarchical' => false, 'name' => 'Renamed'],
        ]);
    });

    it('include the taxonomies in the default seed, without sample content', function (): void {
        $this->seed(DatabaseSeeder::class);

        expect(Taxonomy::query()->count())->toBe(2)
            ->and(Entry::query()->count())->toBe(0);
    });

    it('fill a local site with sample content on request', function (): void {
        $this->seed(DemoContentSeeder::class);

        expect(Entry::query()->ofType(ContentType::PAGE)->count())->toBe(3)
            ->and(Entry::query()->ofType(ContentType::POST)->count())->toBe(13)
            ->and(Entry::query()->published()->count())->toBe(11)
            ->and(DB::table('entry_term')->count())->toBe(16);
    });

    it('never add sample content in production', function (): void {
        app()->detectEnvironment(fn (): string => 'production');

        // Called directly: `db:seed` has its own production prompt, which would hide this guard.
        expect(fn () => app(DemoContentSeeder::class)->run())->toThrow(RuntimeException::class);
        expect(Entry::query()->count())->toBe(0);
    });
});
