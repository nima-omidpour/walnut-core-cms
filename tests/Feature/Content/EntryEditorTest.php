<?php

declare(strict_types=1);

use App\Core\Content\Actions\CreateEntryPreviewLink;
use App\Core\Content\Actions\RenderEntryContent;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Themes\ThemeManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seedRoles();
    $this->freezeSecond();
    app()->setLocale('fa');
    config(['walnut.themes.active' => 'default']);
    app(ThemeManager::class)->boot();
});

const EDITOR_ENTRIES = '/api/admin/v1/entries';

/**
 * @return list<array<string, mixed>>
 */
function paragraphs(string ...$texts): array
{
    return array_map(fn (string $text): array => blockNode('paragraph', ['text' => richText($text)]), $texts);
}

/** A preview link made through the API by the user. */
function previewLink(User $user, Entry $entry): string
{
    $response = signedIn($user, confirmed: false)->json('POST', EDITOR_ENTRIES."/{$entry->id}/preview")->assertCreated();

    return (string) $response->json('data.url');
}

/**
 * @return TestResponse<Response>
 */
function openPreview(User $user, string $url): TestResponse
{
    return test()->actingAs($user)->get($url);
}

describe('preview link', function (): void {
    it('answers a relative signed link for the signed-in user that expires in 30 minutes', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create();

        $response = signedIn($editor, confirmed: false)->json('POST', EDITOR_ENTRIES."/{$entry->id}/preview")->assertCreated();

        $url = (string) $response->json('data.url');
        expect($url)->toStartWith("/preview/entries/{$entry->id}?")
            ->and($url)->toContain('signature=')
            ->and($url)->toContain("user={$editor->id}")
            ->and($response->json('data.expires_at'))->toBe(now()->addMinutes(30)->toIso8601String());
    });

    it('shows a draft to the user the link was made for', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->draft()
            ->create(['title' => 'پیش‌نویس محرمانه', 'content' => paragraphs('متن پیش‌نویس')]);

        openPreview($editor, previewLink($editor, $entry))
            ->assertOk()
            ->assertSee('پیش‌نویس محرمانه')
            ->assertSee('متن پیش‌نویس');
    });

    it('still works just before 30 minutes and is refused after', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create();
        $url = previewLink($editor, $entry);

        $this->travel(29)->minutes();
        openPreview($editor, $url)->assertOk();

        $this->travel(2)->minutes();
        openPreview($editor, $url)->assertForbidden();
    });

    it('refuses a tampered link', function (string $change): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create();
        $other = Entry::factory()->for($editor, 'author')->create();
        $url = previewLink($editor, $entry);

        $tampered = match ($change) {
            'signature' => preg_replace('/signature=[0-9a-f]+/', 'signature='.str_repeat('0', 64), $url),
            'entry' => str_replace("/preview/entries/{$entry->id}?", "/preview/entries/{$other->id}?", $url),
            'expiry' => preg_replace('/expires=\d+/', 'expires='.now()->addDay()->getTimestamp(), $url),
            'no signature' => preg_replace('/&?signature=[0-9a-f]+/', '', $url),
            default => $url,
        };

        openPreview($editor, (string) $tampered)->assertForbidden();
    })->with(['signature', 'entry', 'expiry', 'no signature']);

    it('is tied to its user: someone else signed in is refused', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create();
        $url = previewLink($editor, $entry);

        openPreview(userWithRole('Editor'), $url)->assertForbidden();
        // Changing the user in the link breaks the signature.
        $other = userWithRole('Editor');
        openPreview($other, str_replace("user={$editor->id}", "user={$other->id}", $url))->assertForbidden();
    });

    it('needs a session: a guest is sent to sign in', function (): void {
        $editor = userWithRole('Editor');
        $url = app(CreateEntryPreviewLink::class)->handle(Entry::factory()->for($editor, 'author')->create(), $editor)['url'];

        app('auth')->forgetGuards();
        $this->get($url)->assertRedirect('/admin');
    });

    it('is refused once the user may no longer view the entry', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create();
        $url = previewLink($editor, $entry);

        $editor->syncRoles([]);
        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        openPreview($editor->fresh() ?? $editor, $url)->assertForbidden();
    });

    it('is noindex and never cached', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create(['content' => paragraphs('سلام')]);

        $response = openPreview($editor, previewLink($editor, $entry))->assertOk();

        expect($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow')
            ->and($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->get('Cache-Control'))->toContain('private')
            ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        // Rendered fresh: nothing went into the rendered-HTML cache.
        expect(Cache::has(RenderEntryContent::key((int) $entry->id)))->toBeFalse();
    });

    it('shows the user\'s autosaved copy of a published entry', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create(['title' => 'منتشرشده', 'content' => paragraphs('متن زنده')]);
        EntryAutosave::query()->create([
            'entry_id' => $entry->id, 'user_id' => $editor->id, 'title' => 'نسخه خودکار',
            'content' => paragraphs('متن ذخیره‌نشده'), 'terms' => [],
        ]);

        openPreview($editor, previewLink($editor, $entry))
            ->assertOk()
            ->assertSee('نسخه خودکار')
            ->assertSee('متن ذخیره‌نشده')
            ->assertDontSee('متن زنده');
    });

    it('escapes the title and sanitises the content', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create(['title' => '<script>alert(1)</script>']);

        openPreview($editor, previewLink($editor, $entry))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    });

    it('lets an author preview only entries they may view', function (): void {
        $author = userWithRole('Author');
        $theirs = Entry::factory()->create();

        signedIn($author, confirmed: false)->json('POST', EDITOR_ENTRIES."/{$theirs->id}/preview")->assertCreated();
        signedIn($author, confirmed: false)->json('POST', EDITOR_ENTRIES.'/999999/preview')->assertNotFound();
    });
});

describe('autosave', function (): void {
    it('saves a draft into the entry and answers the new updated_at', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->draft()->create(['title' => 'قدیمی']);
        $loaded = $entry->updated_at?->toIso8601String();
        $this->travel(5)->seconds();

        $response = signedIn($editor, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", [
            'title' => 'تازه',
            'content' => paragraphs('خودکار ذخیره شد'),
            'updated_at' => $loaded,
        ])->assertOk();

        $entry->refresh();
        expect($response->json('data.target'))->toBe('entry')
            ->and($response->json('data.entry.title'))->toBe('تازه')
            ->and($response->json('data.entry.updated_at'))->toBe($entry->updated_at?->toIso8601String())
            ->and($response->json('data.saved_at'))->toBe($entry->updated_at?->toIso8601String())
            ->and($entry->title)->toBe('تازه')
            ->and($entry->status)->toBe(EntryStatus::Draft)
            ->and($entry->content)->toHaveCount(1)
            ->and(EntryAutosave::query()->count())->toBe(0);
    });

    it('saves an entry waiting for review into the entry too', function (): void {
        $author = userWithRole('Author');
        $entry = Entry::factory()->for($author, 'author')->pending()->create();

        signedIn($author, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'در انتظار'])
            ->assertOk()->assertJsonPath('data.target', 'entry');

        expect($entry->refresh()->title)->toBe('در انتظار');
    });

    it('keeps a published entry as it is and saves the edits to the user\'s copy', function (string $state): void {
        $editor = userWithRole('Editor');
        $tag = Term::factory()->tag()->create();
        /** @var Entry $entry */
        $entry = Entry::factory()->for($editor, 'author')->{$state}()->create(['title' => 'زنده', 'slug' => 'live', 'content' => paragraphs('قبلی')]);
        $entry->terms()->attach($tag);
        $before = $entry->refresh()->updated_at?->toIso8601String();
        $this->travel(5)->seconds();

        $response = signedIn($editor, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", [
            'title' => 'ویرایش در جریان',
            'content' => paragraphs('نیمه‌کاره'),
            'updated_at' => $before,
        ])->assertOk();

        expect($response->json('data.target'))->toBe('copy')
            ->and($response->json('data.entry.title'))->toBe('زنده')
            ->and($response->json('data.entry.updated_at'))->toBe($before)
            ->and($response->json('data.saved_at'))->toBe(now()->toIso8601String());

        $entry->refresh();
        expect($entry->title)->toBe('زنده')
            ->and($entry->updated_at?->toIso8601String())->toBe($before);

        $copy = EntryAutosave::findFor($entry, $editor);
        expect($copy)->not->toBeNull()
            ->and($copy?->title)->toBe('ویرایش در جریان')
            // Fields not sent come from the entry.
            ->and($copy?->slug)->toBe('live')
            ->and($copy?->terms)->toBe([$tag->id])
            ->and($copy?->content)->toHaveCount(1);
    })->with(['published', 'scheduled']);

    it('updates the same copy on the next autosave', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();
        $browser = signedIn($editor, confirmed: false);

        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'یک', 'excerpt' => 'خلاصه'])->assertOk();
        $this->travel(30)->seconds();
        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'دو'])->assertOk();

        $copy = EntryAutosave::findFor($entry, $editor);
        expect(EntryAutosave::query()->count())->toBe(1)
            ->and($copy?->title)->toBe('دو')
            ->and($copy?->excerpt)->toBe('خلاصه')
            ->and($copy?->updated_at?->toIso8601String())->toBe(now()->toIso8601String());
    });

    it('returns the user\'s copy, and null when there is none', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();
        $browser = signedIn($editor, confirmed: false);

        $browser->json('GET', EDITOR_ENTRIES."/{$entry->id}/autosave")->assertOk()->assertExactJson(['data' => null]);

        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'کپی'])->assertOk();

        $response = $browser->json('GET', EDITOR_ENTRIES."/{$entry->id}/autosave")->assertOk();
        expect($response->json('data'))->toHaveKeys(['title', 'slug', 'excerpt', 'content', 'fields', 'terms', 'saved_at'])
            ->and($response->json('data.title'))->toBe('کپی');

        // Another editor does not see it.
        signedIn(userWithRole('Editor'), confirmed: false)
            ->json('GET', EDITOR_ENTRIES."/{$entry->id}/autosave")->assertOk()->assertExactJson(['data' => null]);
    });

    it('discards the copy', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();
        $browser = signedIn($editor, confirmed: false);
        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'کپی'])->assertOk();

        $browser->json('DELETE', EDITOR_ENTRIES."/{$entry->id}/autosave")->assertNoContent();

        expect(EntryAutosave::query()->count())->toBe(0);
    });

    it('drops the saver\'s copy when they save the entry, and keeps other users\' copies', function (): void {
        $editor = userWithRole('Editor');
        $colleague = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();
        signedIn($colleague, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'همکار'])->assertOk();
        $browser = signedIn($editor, confirmed: false);
        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'من'])->assertOk();

        $browser->json('PATCH', EDITOR_ENTRIES."/{$entry->id}", ['title' => 'ذخیره نهایی'])->assertOk();

        expect(EntryAutosave::findFor($entry, $editor))->toBeNull()
            ->and(EntryAutosave::findFor($entry, $colleague)?->title)->toBe('همکار');
    });

    it('answers 409 when someone saved the entry since it was loaded', function (string $state): void {
        $editor = userWithRole('Editor');
        /** @var Entry $entry */
        $entry = Entry::factory()->for($editor, 'author')->{$state}()->create();
        $loaded = $entry->updated_at?->toIso8601String();
        $this->travel(5)->seconds();
        $entry->forceFill(['title' => 'someone else'])->save();

        signedIn($editor, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", [
            'title' => 'mine',
            'updated_at' => $loaded,
        ])->assertStatus(409)->assertJsonPath('code', 'edit_conflict');

        expect(EntryAutosave::query()->count())->toBe(0);
    })->with(['draft', 'published']);

    it('checks the blocks of a copy like a save (422)', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();

        signedIn($editor, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", [
            'content' => [blockNode('button', ['label' => 'x', 'url' => 'javascript:alert(1)'])],
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');

        expect(EntryAutosave::query()->count())->toBe(0);
    });

    it('refuses an HTML block in a copy without content.html, and logs it', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();

        signedIn($editor, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", [
            'content' => [blockNode('html', ['html' => '<p>hi</p>'])],
        ])->assertUnprocessable()->assertJsonValidationErrors(['content.0.type']);

        expect(EntryAutosave::query()->count())->toBe(0)
            ->and(DB::table('activity_log')->where('event', 'restricted_block_denied')->count())->toBe(1);
    });

    it('refuses an entry in the trash (422)', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->published()->create();
        $entry->delete();

        signedIn($editor, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'x'])
            ->assertUnprocessable()->assertJsonPath('code', 'invalid_transition');
    });

    it('does not let an author autosave someone else\'s entry', function (): void {
        $author = userWithRole('Author');
        $entry = Entry::factory()->published()->create();

        signedIn($author, confirmed: false)->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['title' => 'x'])->assertForbidden();
        signedIn($author, confirmed: false)->json('GET', EDITOR_ENTRIES."/{$entry->id}/autosave")->assertForbidden();
        expect(EntryAutosave::query()->count())->toBe(0);
    });

    it('validates the featured image id', function (): void {
        $editor = userWithRole('Editor');
        $entry = Entry::factory()->for($editor, 'author')->create();
        $browser = signedIn($editor, confirmed: false);

        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['fields' => ['featured_image' => 'x']])
            ->assertUnprocessable()->assertJsonValidationErrors(['fields.featured_image']);
        $browser->json('PUT', EDITOR_ENTRIES."/{$entry->id}/autosave", ['fields' => ['featured_image' => 12]])->assertOk();

        expect($entry->refresh()->fields)->toBe(['featured_image' => 12]);
    });
});

describe('taxonomies', function (): void {
    it('lists taxonomies with their terms, sorted by name', function (): void {
        $editor = userWithRole('Editor');
        $news = Term::factory()->category()->create(['name' => 'خبر']);
        Term::factory()->category()->childOf($news)->create(['name' => 'اقتصاد']);
        Term::factory()->tag()->create(['name' => 'بیمه']);

        $response = signedIn($editor, confirmed: false)->json('GET', '/api/admin/v1/taxonomies')->assertOk();

        $byKey = collect((array) $response->json('data'))->keyBy('key');
        expect($byKey->keys()->sort()->values()->all())->toBe([Taxonomy::CATEGORY, Taxonomy::TAG])
            ->and($byKey[Taxonomy::CATEGORY]['hierarchical'])->toBeTrue()
            ->and(array_column($byKey[Taxonomy::CATEGORY]['terms'], 'name'))->toBe(['اقتصاد', 'خبر'])
            ->and($byKey[Taxonomy::CATEGORY]['terms'][0]['parent_id'])->toBe($news->id)
            ->and(array_column($byKey[Taxonomy::TAG]['terms'], 'name'))->toBe(['بیمه']);
    });

    it('uses two queries however many taxonomies there are', function (): void {
        $editor = userWithRole('Editor');
        Term::factory()->count(3)->category()->create();
        Term::factory()->count(3)->tag()->create();
        $browser = signedIn($editor, confirmed: false);

        DB::enableQueryLog();
        $browser->json('GET', '/api/admin/v1/taxonomies')->assertOk();
        $queries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'taxonomies') || str_contains($query['query'], '"terms"'));

        expect($queries)->toHaveCount(2);
    });
});
