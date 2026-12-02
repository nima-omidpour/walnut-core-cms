<?php

declare(strict_types=1);

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Term;
use App\Core\I18n\Locale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\Support\Browser;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seedRoles();
    // Whole seconds: the database stores timestamps without fractions.
    $this->freezeSecond();
});

const ENTRIES = '/api/admin/v1/entries';

/**
 * JSON rows from a response, typed for static analysis.
 *
 * @return Collection<int, array<string, mixed>>
 */
function jsonRows(mixed $rows): Collection
{
    /** @var list<array<string, mixed>> $list */
    $list = is_array($rows) ? array_values($rows) : [];

    return collect($list);
}

function contentEditor(): User
{
    return userWithRole('Editor');
}

function contentAuthor(): User
{
    return userWithRole('Author');
}

function asUser(User $user): Browser
{
    return signedIn($user, confirmed: false);
}

describe('listing', function (): void {
    it('lists entries in the envelope, without content, with author, terms and abilities', function (): void {
        $editor = contentEditor();
        $tag = Term::factory()->tag()->create(['name' => 'بیمه']);
        Entry::factory()->for($editor, 'author')->create(['title' => 'نوشته اول'])->terms()->attach($tag);

        $response = asUser($editor)->json('GET', ENTRIES)->assertOk();

        expect($response->json('meta.total'))->toBe(1)
            ->and($response->json('data.0'))->toHaveKeys(['id', 'type', 'locale', 'title', 'slug', 'status', 'author', 'terms', 'abilities', 'updated_at'])
            ->and($response->json('data.0'))->not->toHaveKey('content')
            ->and($response->json('data.0.author.name'))->toBe($editor->name)
            ->and($response->json('data.0.terms'))->toBe([['id' => $tag->id, 'name' => 'بیمه', 'slug' => $tag->slug, 'taxonomy' => 'tag']])
            ->and($response->json('data.0.abilities'))->toBe(['update' => true, 'publish' => true, 'delete' => true]);
    });

    it('shows an author what they may do with their own and with others\' entries', function (): void {
        $author = contentAuthor();
        Entry::factory()->for($author, 'author')->create(['title' => 'mine']);
        Entry::factory()->create(['title' => 'theirs']);

        $rows = jsonRows(asUser($author)->json('GET', ENTRIES, ['sort' => 'title'])->assertOk()->json('data'))->keyBy('title');

        expect($rows['mine']['abilities'])->toBe(['update' => true, 'publish' => false, 'delete' => true])
            ->and($rows['theirs']['abilities'])->toBe(['update' => false, 'publish' => false, 'delete' => false]);
    });

    it('filters by type, status, author, term and language-free search', function (): void {
        $editor = contentEditor();
        $sara = User::factory()->create();
        $news = Term::factory()->category()->create();
        Entry::factory()->page()->published()->create(['title' => 'درباره ما']);
        $post = Entry::factory()->post()->draft()->for($sara, 'author')->create(['title' => 'راهنمای بیمه کسب‌وکار']);
        $post->terms()->attach($news);
        Entry::factory()->post()->published()->create(['title' => 'اخبار هفته', 'excerpt' => 'خلاصه‌ای درباره بیمه']);

        $titles = fn (array $filter): array => jsonRows(asUser($editor)->json('GET', ENTRIES, ['filter' => $filter, 'sort' => 'title'])->assertOk()->json('data'))->pluck('title')->all();

        expect($titles(['type' => 'page']))->toBe(['درباره ما'])
            ->and($titles(['type' => 'post', 'status' => 'draft']))->toBe(['راهنمای بیمه کسب‌وکار'])
            ->and($titles(['author' => $sara->id]))->toBe(['راهنمای بیمه کسب‌وکار'])
            ->and($titles(['term' => $news->id]))->toBe(['راهنمای بیمه کسب‌وکار'])
            ->and($titles(['search' => 'بیمه']))->toBe(['اخبار هفته', 'راهنمای بیمه کسب‌وکار']);
    });

    it('filters by publish date range', function (): void {
        $editor = contentEditor();
        Entry::factory()->published()->create(['title' => 'old', 'published_at' => '2026-01-10 08:00:00']);
        Entry::factory()->published()->create(['title' => 'mid', 'published_at' => '2026-02-10 08:00:00']);
        Entry::factory()->published()->create(['title' => 'new', 'published_at' => '2026-03-10 08:00:00']);

        $response = asUser($editor)->json('GET', ENTRIES, ['filter' => [
            'published_after' => '2026-02-01T00:00:00Z',
            'published_before' => '2026-02-28T23:59:59Z',
        ]])->assertOk();

        expect(jsonRows($response->json('data'))->pluck('title')->all())->toBe(['mid']);
    });

    it('shows the trash only when asked', function (): void {
        $editor = contentEditor();
        Entry::factory()->create(['title' => 'live']);
        Entry::factory()->create(['title' => 'binned'])->delete();

        $default = asUser($editor)->json('GET', ENTRIES)->json('data.*.title');
        $only = asUser($editor)->json('GET', ENTRIES, ['filter' => ['trashed' => 'only']])->json('data');
        $with = asUser($editor)->json('GET', ENTRIES, ['filter' => ['trashed' => 'with']])->json('meta.total');

        expect($default)->toBe(['live'])
            ->and(jsonRows($only)->pluck('title')->all())->toBe(['binned'])
            ->and($only[0]['deleted_at'])->not->toBeNull()
            ->and($with)->toBe(2);
    });

    it('sorts by the allowed columns, newest change first by default', function (): void {
        $editor = contentEditor();
        Entry::factory()->create(['title' => 'B', 'updated_at' => now()->subDay()]);
        Entry::factory()->create(['title' => 'A', 'updated_at' => now()]);
        Entry::factory()->create(['title' => 'C', 'updated_at' => now()->subDays(2)]);

        expect(asUser($editor)->json('GET', ENTRIES)->json('data.*.title'))->toBe(['A', 'B', 'C'])
            ->and(asUser($editor)->json('GET', ENTRIES, ['sort' => 'title'])->json('data.*.title'))->toBe(['A', 'B', 'C'])
            ->and(asUser($editor)->json('GET', ENTRIES, ['sort' => '-title'])->json('data.*.title'))->toBe(['C', 'B', 'A']);
    });

    it('rejects unknown filters and sorts with 400, and bad filter values with 422', function (): void {
        $browser = asUser(contentEditor());

        $browser->json('GET', ENTRIES, ['filter' => ['secret' => 'x']])->assertStatus(400)->assertJsonPath('code', 'invalid_query');
        $browser->json('GET', ENTRIES, ['sort' => 'content'])->assertStatus(400);
        $browser->json('GET', ENTRIES, ['filter' => ['status' => 'archived']])->assertStatus(422)->assertJsonValidationErrors('filter.status');
    });

    it('uses the same number of queries for 2 entries as for 12 (no N+1)', function (): void {
        $browser = asUser(contentEditor());
        $tags = Term::factory()->tag()->count(3)->create();
        $count = function () use ($browser): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $browser->json('GET', ENTRIES)->assertOk();

            return count(DB::getQueryLog());
        };

        Entry::factory()->count(2)->create()->each(fn (Entry $e) => $e->terms()->attach($tags->pluck('id')));
        $few = $count();
        Entry::factory()->count(10)->create()->each(fn (Entry $e) => $e->terms()->attach($tags->pluck('id')));
        $many = $count();

        expect($many)->toBe($few);
    });
});

describe('show', function (): void {
    it('returns one entry with its content', function (): void {
        $entry = Entry::factory()->create(['content' => [blockNode('heading', ['level' => 2, 'text' => richText('سلام'), 'anchor' => ''])]]);

        asUser(contentEditor())->json('GET', ENTRIES."/{$entry->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $entry->id)
            ->assertJsonPath('data.content.0.attrs.text.0.text', 'سلام')
            ->assertJsonPath('data.updated_at', $entry->updated_at?->toIso8601String());
    });

    it('also shows an entry in the trash', function (): void {
        $entry = Entry::factory()->create();
        $entry->delete();

        asUser(contentEditor())->json('GET', ENTRIES."/{$entry->id}")->assertOk()->assertJsonPath('data.id', $entry->id);
    });

    it('answers 404 for an unknown entry', function (): void {
        asUser(contentEditor())->json('GET', ENTRIES.'/99999')->assertNotFound()->assertJsonPath('code', 'not_found');
    });
});

describe('create', function (): void {
    it('creates a draft by the signed-in user, with a slug and terms', function (): void {
        $author = contentAuthor();
        $tag = Term::factory()->tag()->create();

        $response = asUser($author)->json('POST', ENTRIES, [
            'type' => 'post',
            'title' => 'راهنمای انتخاب بیمه',
            'excerpt' => 'خلاصه',
            'content' => [blockNode('heading', ['text' => richText('متن')])],
            'terms' => [$tag->id],
        ])->assertCreated();

        expect($response->json('data.status'))->toBe('draft')
            ->and($response->json('data.slug'))->toBe('راهنمای-انتخاب-بیمه')
            ->and($response->json('data.author.id'))->toBe($author->id)
            ->and($response->json('data.terms.0.id'))->toBe($tag->id)
            ->and($response->json('data.locale'))->toBe('fa');
    });

    it('ignores fields it does not accept, such as status and author', function (): void {
        $author = contentAuthor();
        $other = User::factory()->create();

        $response = asUser($author)->json('POST', ENTRIES, [
            'type' => 'post', 'title' => 'x', 'status' => 'published', 'author_id' => $other->id,
            'published_at' => now()->toIso8601String(), 'deleted_at' => now()->toIso8601String(),
        ])->assertCreated();

        expect($response->json('data.status'))->toBe('draft')
            ->and($response->json('data.author.id'))->toBe($author->id)
            ->and($response->json('data.published_at'))->toBeNull()
            ->and($response->json('data.deleted_at'))->toBeNull();
    });

    it('validates the input', function (array $payload, string $field): void {
        asUser(contentEditor())->json('POST', ENTRIES, ['type' => 'post', 'title' => 'x', ...$payload])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors($field);
    })->with([
        'no title' => [['title' => ''], 'title'],
        'unknown type' => [['type' => 'product'], 'type'],
        'unknown locale' => [['locale' => 'de'], 'locale'],
        'title too long' => [['title' => str_repeat('a', 256)], 'title'],
        'template is a path' => [['template' => '../../.env'], 'template'],
        'missing term' => [['terms' => [99999]], 'terms.0'],
        'content is not a list' => [['content' => ['a' => 1]], 'content'],
        'an unknown block' => [['content' => [['id' => 'abcdefgh', 'type' => 'slider', 'v' => 1, 'attrs' => []]]], 'content.0.type'],
        'an unsafe button link' => [['content' => [['id' => 'abcdefgh', 'type' => 'button', 'v' => 1, 'attrs' => ['url' => 'javascript:alert(1)']]]], 'content.0.attrs.url'],
        'parent for a post' => [['parent_id' => 1], 'parent_id'],
    ]);
});

describe('update', function (): void {
    it('updates the given fields and keeps the rest', function (): void {
        $author = contentAuthor();
        $entry = Entry::factory()->for($author, 'author')->create(['title' => 'قدیمی', 'excerpt' => 'خلاصه', 'slug' => 'old']);

        $response = asUser($author)->json('PATCH', ENTRIES."/{$entry->id}", ['title' => 'جدید'])->assertOk();

        expect($response->json('data.title'))->toBe('جدید')
            ->and($response->json('data.excerpt'))->toBe('خلاصه')
            ->and($response->json('data.slug'))->toBe('old');
    });

    it('replaces the terms when given', function (): void {
        $editor = contentEditor();
        [$a, $b] = Term::factory()->tag()->count(2)->create()->all();
        $entry = Entry::factory()->create();
        $entry->terms()->attach($a);

        asUser($editor)->json('PATCH', ENTRIES."/{$entry->id}", ['terms' => [$b->id]])->assertOk()->assertJsonPath('data.terms.0.id', $b->id);
        asUser($editor)->json('PATCH', ENTRIES."/{$entry->id}", ['terms' => []])->assertOk()->assertJsonPath('data.terms', []);
    });

    it('answers 409 when someone saved after the entry was loaded', function (): void {
        $editor = contentEditor();
        $entry = Entry::factory()->create();
        $loaded = $entry->updated_at?->toIso8601String();
        $this->travel(5)->seconds();
        asUser($editor)->json('PATCH', ENTRIES."/{$entry->id}", ['title' => 'first', 'updated_at' => $loaded])->assertOk();

        asUser($editor)->json('PATCH', ENTRIES."/{$entry->id}", ['title' => 'second', 'updated_at' => $loaded])
            ->assertStatus(409)
            ->assertJsonPath('code', 'edit_conflict');
        expect($entry->refresh()->title)->toBe('first');
    });

    it('does not let an author edit another author\'s entry', function (): void {
        $entry = Entry::factory()->create(['title' => 'theirs']);

        asUser(contentAuthor())->json('PATCH', ENTRIES."/{$entry->id}", ['title' => 'hijacked'])->assertForbidden();
        expect($entry->refresh()->title)->toBe('theirs');
    });

    it('lets an editor edit anyone\'s entry', function (): void {
        $entry = Entry::factory()->create();

        asUser(contentEditor())->json('PATCH', ENTRIES."/{$entry->id}", ['title' => 'edited'])->assertOk();
    });

    it('validates the input and refuses changes to a trashed entry', function (): void {
        $editor = contentEditor();
        $entry = Entry::factory()->create();

        asUser($editor)->json('PATCH', ENTRIES."/{$entry->id}", ['title' => ''])->assertStatus(422)->assertJsonValidationErrors('title');

        $entry->delete();
        asUser($editor)->json('PATCH', ENTRIES."/{$entry->id}", ['title' => 'x'])->assertStatus(422)->assertJsonPath('code', 'invalid_transition');
    });

    it('answers 404 for an unknown entry', function (): void {
        asUser(contentEditor())->json('PATCH', ENTRIES.'/99999', ['title' => 'x'])->assertNotFound();
    });
});

describe('status changes', function (): void {
    it('lets an author submit their own draft for review but not publish it', function (): void {
        $author = contentAuthor();
        $entry = Entry::factory()->for($author, 'author')->draft()->create();

        asUser($author)->json('POST', ENTRIES."/{$entry->id}/publish")->assertForbidden();
        asUser($author)->json('POST', ENTRIES."/{$entry->id}/submit")->assertOk()->assertJsonPath('data.status', 'pending');
    });

    it('lets an editor publish, unpublish and schedule anyone\'s entry', function (): void {
        $editor = contentEditor();
        $entry = Entry::factory()->pending()->create();

        asUser($editor)->json('POST', ENTRIES."/{$entry->id}/publish")->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.published_at', now()->toIso8601String());
        asUser($editor)->json('POST', ENTRIES."/{$entry->id}/unpublish")->assertOk()->assertJsonPath('data.status', 'draft');

        $at = now()->addDays(3)->setTime(5, 30);
        asUser($editor)->json('POST', ENTRIES."/{$entry->id}/schedule", ['published_at' => $at->toIso8601String()])
            ->assertOk()
            ->assertJsonPath('data.status', 'scheduled')
            ->assertJsonPath('data.published_at', $at->toIso8601String());
    });

    it('requires a future time to schedule', function (): void {
        $entry = Entry::factory()->draft()->create();

        asUser(contentEditor())->json('POST', ENTRIES."/{$entry->id}/schedule", ['published_at' => now()->subHour()->toIso8601String()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('published_at');
    });

    it('refuses an invalid transition with 422', function (): void {
        $entry = Entry::factory()->published()->create();

        asUser(contentEditor())->json('POST', ENTRIES."/{$entry->id}/publish")
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid_transition');
    });

    it('trashes and restores, and refuses to publish while trashed', function (): void {
        $editor = contentEditor();
        $entry = Entry::factory()->published()->create();

        asUser($editor)->json('DELETE', ENTRIES."/{$entry->id}")->assertOk()->assertJsonPath('data.status', 'published');
        expect(Entry::query()->find($entry->id))->toBeNull();

        asUser($editor)->json('POST', ENTRIES."/{$entry->id}/publish")->assertStatus(422)->assertJsonPath('code', 'invalid_transition');

        asUser($editor)->json('POST', ENTRIES."/{$entry->id}/restore")->assertOk()->assertJsonPath('data.deleted_at', null);
        expect(Entry::query()->find($entry->id))->not->toBeNull();
    });

    it('does not let an author trash another author\'s entry', function (): void {
        $entry = Entry::factory()->create();

        asUser(contentAuthor())->json('DELETE', ENTRIES."/{$entry->id}")->assertForbidden();
        expect($entry->refresh()->trashed())->toBeFalse();
    });

    it('answers 401 to guests', function (): void {
        $entry = Entry::factory()->create();

        browser()->json('POST', ENTRIES."/{$entry->id}/publish")->assertUnauthorized();
    });
});

describe('bulk actions', function (): void {
    it('publishes many entries at once', function (): void {
        $ids = Entry::factory()->draft()->count(3)->create()->modelKeys();

        $response = asUser(contentEditor())->json('POST', ENTRIES.'/bulk', ['action' => 'publish', 'ids' => $ids])->assertOk();

        expect($response->json('data.succeeded'))->toBe($ids)
            ->and($response->json('data.failed'))->toBe([])
            ->and(Entry::query()->where('status', EntryStatus::Published->value)->count())->toBe(3);
    });

    it('with mixed permissions, changes what the user may change and reports the rest', function (): void {
        $author = contentAuthor();
        $mine = Entry::factory()->for($author, 'author')->create();
        $theirs = Entry::factory()->create();

        $response = asUser($author)->json('POST', ENTRIES.'/bulk', ['action' => 'trash', 'ids' => [$mine->id, $theirs->id, 99999]])->assertOk();

        expect($response->json('data.succeeded'))->toBe([$mine->id])
            ->and($response->json('data.failed'))->toBe([
                ['id' => $theirs->id, 'code' => 'forbidden', 'message' => 'You may not do this to this entry.'],
                ['id' => 99999, 'code' => 'not_found', 'message' => 'This entry does not exist.'],
            ])
            ->and($mine->refresh()->trashed())->toBeTrue()
            ->and($theirs->refresh()->trashed())->toBeFalse();
    });

    it('reports entries in the wrong state without stopping the others', function (): void {
        $draft = Entry::factory()->draft()->create();
        $published = Entry::factory()->published()->create();

        $response = asUser(contentEditor())->json('POST', ENTRIES.'/bulk', ['action' => 'publish', 'ids' => [$published->id, $draft->id]])->assertOk();

        expect($response->json('data.succeeded'))->toBe([$draft->id])
            ->and($response->json('data.failed.0.code'))->toBe('invalid_transition');
    });

    it('lets an author not publish anything in bulk', function (): void {
        $author = contentAuthor();
        $mine = Entry::factory()->for($author, 'author')->draft()->create();

        $response = asUser($author)->json('POST', ENTRIES.'/bulk', ['action' => 'publish', 'ids' => [$mine->id]])->assertOk();

        expect($response->json('data.failed.0.code'))->toBe('forbidden')
            ->and($mine->refresh()->status)->toBe(EntryStatus::Draft);
    });

    it('validates the action and the ids', function (array $payload, string $field): void {
        asUser(contentEditor())->json('POST', ENTRIES.'/bulk', $payload)->assertStatus(422)->assertJsonValidationErrors($field);
    })->with([
        'unknown action' => [['action' => 'delete_forever', 'ids' => [1]], 'action'],
        'no ids' => [['action' => 'publish', 'ids' => []], 'ids'],
        'too many ids' => [['action' => 'publish', 'ids' => range(1, 101)], 'ids'],
        'repeated ids' => [['action' => 'publish', 'ids' => [1, 1]], 'ids.0'],
    ]);
});

it('keeps entry languages apart in slugs through the API', function (): void {
    $editor = contentEditor();

    $fa = asUser($editor)->json('POST', ENTRIES, ['type' => 'page', 'title' => 'About'])->json('data.slug');
    $en = asUser($editor)->json('POST', ENTRIES, ['type' => 'page', 'title' => 'About', 'locale' => Locale::En->value])->json('data.slug');

    expect($fa)->toBe('about')->and($en)->toBe('about');
});
