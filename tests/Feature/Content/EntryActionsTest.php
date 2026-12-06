<?php

declare(strict_types=1);

use App\Core\Api\Exceptions\EditConflict;
use App\Core\Content\Actions\CreateEntry;
use App\Core\Content\Actions\PublishEntry;
use App\Core\Content\Actions\RestoreEntry;
use App\Core\Content\Actions\ScheduleEntry;
use App\Core\Content\Actions\TrashEntry;
use App\Core\Content\Actions\UnpublishEntry;
use App\Core\Content\Actions\UpdateEntry;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryCreated;
use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Events\EntryRestored;
use App\Core\Content\Events\EntryScheduled;
use App\Core\Content\Events\EntryTrashed;
use App\Core\Content\Events\EntryUnpublished;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Event::fake();
    // Whole seconds: the database stores timestamps without fractions.
    $this->freezeSecond();
});

/**
 * @param  array<string, mixed>  $data
 */
function newEntry(array $data, string $type = ContentType::POST, ?User $author = null): Entry
{
    return app(CreateEntry::class)->handle($author ?? User::factory()->create(), $type, $data);
}

/**
 * @return array<string, list<string>>
 */
function errorsOf(Closure $action): array
{
    try {
        $action();
    } catch (ValidationException $e) {
        return $e->errors();
    }

    return [];
}

describe('CreateEntry', function (): void {
    it('creates a draft with a slug from the title and fires EntryCreated', function (): void {
        $author = User::factory()->create();

        $entry = newEntry(['title' => 'راهنمای انتخاب بیمه', 'excerpt' => 'خلاصه'], author: $author)->refresh();

        expect($entry->status)->toBe(EntryStatus::Draft)
            ->and($entry->type)->toBe(ContentType::POST)
            ->and($entry->locale)->toBe(Locale::Fa)
            ->and($entry->slug)->toBe('راهنمای-انتخاب-بیمه')
            ->and($entry->author_id)->toBe($author->id)
            ->and($entry->content)->toBe([])
            ->and($entry->published_at)->toBeNull();
        Event::assertDispatched(EntryCreated::class, fn (EntryCreated $e): bool => $e->entry->is($entry));
    });

    it('uses the slug the editor typed, normalised and unique', function (): void {
        Entry::factory()->post()->create(['slug' => 'about-us']);

        expect(newEntry(['title' => 'درباره ما', 'slug' => 'About Us'])->slug)->toBe('about-us-2');
    });

    it('makes the slug from the title when the typed one is blank', function (): void {
        expect(newEntry(['title' => 'درباره ما', 'slug' => '  '])->slug)->toBe('درباره-ما');
    });

    it('places a page under another page in the same language', function (): void {
        $parent = Entry::factory()->page()->create();

        expect(newEntry(['title' => 'تیم ما', 'parent_id' => $parent->id], ContentType::PAGE)->parent_id)->toBe($parent->id);
    });

    it('refuses a parent for posts, across languages or that does not exist', function (): void {
        $page = Entry::factory()->page()->create();
        $englishPage = Entry::factory()->page()->inLocale(Locale::En)->create();

        expect(errorsOf(fn () => newEntry(['title' => 'x', 'parent_id' => $page->id])))->toHaveKey('parent_id')
            ->and(errorsOf(fn () => newEntry(['title' => 'x', 'parent_id' => $englishPage->id], ContentType::PAGE)))->toHaveKey('parent_id')
            ->and(errorsOf(fn () => newEntry(['title' => 'x', 'parent_id' => 99999], ContentType::PAGE)))->toHaveKey('parent_id');
        expect(Entry::query()->where('title', 'x')->exists())->toBeFalse();
    });
});

describe('UpdateEntry', function (): void {
    it('changes only the given fields, keeps the slug and fires EntryUpdated with what changed', function (): void {
        $entry = Entry::factory()->create(['title' => 'قدیمی', 'slug' => 'old', 'excerpt' => 'خلاصه']);

        $heading = blockNode('heading', ['level' => 2, 'text' => richText('متن'), 'anchor' => '']);
        $updated = app(UpdateEntry::class)->handle($entry, ['title' => 'جدید', 'content' => [$heading]]);

        expect($updated->title)->toBe('جدید')
            ->and($updated->slug)->toBe('old')
            ->and($updated->excerpt)->toBe('خلاصه')
            ->and($updated->content)->toBe([$heading]);
        Event::assertDispatched(EntryUpdated::class, fn (EntryUpdated $e): bool => $e->changed === ['title', 'content'] && $e->previousSlug === null);
    });

    it('changes the slug only when asked, and reports the old one', function (): void {
        Entry::factory()->post()->create(['slug' => 'taken']);
        $entry = Entry::factory()->post()->create(['slug' => 'old']);

        $updated = app(UpdateEntry::class)->handle($entry, ['slug' => 'Taken']);

        expect($updated->slug)->toBe('taken-2');
        Event::assertDispatched(EntryUpdated::class, fn (EntryUpdated $e): bool => $e->previousSlug === 'old' && in_array('slug', $e->changed, true));
    });

    it('keeps its own slug when the same one is sent back', function (): void {
        $entry = Entry::factory()->post()->create(['slug' => 'about']);

        expect(app(UpdateEntry::class)->handle($entry, ['slug' => 'about'])->slug)->toBe('about');
        Event::assertNotDispatched(EntryUpdated::class);
    });

    it('makes a new slug from the title when the slug is cleared', function (): void {
        $entry = Entry::factory()->post()->create(['title' => 'درباره ما', 'slug' => 'old']);

        expect(app(UpdateEntry::class)->handle($entry, ['slug' => ''])->slug)->toBe('درباره-ما');
    });

    it('fires nothing when nothing changed', function (): void {
        $entry = Entry::factory()->create(['title' => 'همان']);

        app(UpdateEntry::class)->handle($entry, ['title' => 'همان']);

        Event::assertNotDispatched(EntryUpdated::class);
    });

    it('refuses to edit a trashed entry', function (): void {
        $entry = Entry::factory()->create();
        $entry->delete();

        expect(fn () => app(UpdateEntry::class)->handle($entry, ['title' => 'x']))->toThrow(InvalidEntryTransition::class);
    });

    it('answers 409 when someone saved since the entry was loaded', function (): void {
        $entry = Entry::factory()->create();
        $loaded = $entry->updated_at?->toIso8601String();
        $this->travel(5)->seconds();
        app(UpdateEntry::class)->handle($entry, ['title' => 'first save']);

        expect(fn () => app(UpdateEntry::class)->handle($entry, ['title' => 'second save', 'updated_at' => $loaded]))
            ->toThrow(EditConflict::class);
        expect($entry->refresh()->title)->toBe('first save');
    });

    it('refuses to put a page under itself or under its own sub-page', function (): void {
        $about = Entry::factory()->page()->create();
        $team = Entry::factory()->childOf($about)->create();
        $people = Entry::factory()->childOf($team)->create();

        expect(errorsOf(fn () => app(UpdateEntry::class)->handle($about, ['parent_id' => $about->id])))->toHaveKey('parent_id')
            ->and(errorsOf(fn () => app(UpdateEntry::class)->handle($about, ['parent_id' => $people->id])))->toHaveKey('parent_id')
            ->and(errorsOf(fn () => app(UpdateEntry::class)->handle($people, ['parent_id' => null])))->toBe([]);
        expect($about->refresh()->parent_id)->toBeNull();
    });
});

describe('PublishEntry', function (): void {
    it('publishes a draft now and fires EntryPublished', function (): void {
        $entry = Entry::factory()->draft()->create();

        $published = app(PublishEntry::class)->handle($entry);

        expect($published->status)->toBe(EntryStatus::Published)
            ->and($published->published_at?->equalTo(now()))->toBeTrue()
            ->and($published->isPublished())->toBeTrue();
        Event::assertDispatched(EntryPublished::class, fn (EntryPublished $e): bool => $e->entry->is($entry));
    });

    it('publishes a scheduled entry early, from now', function (): void {
        $entry = Entry::factory()->scheduled()->create();

        expect(app(PublishEntry::class)->handle($entry)->published_at?->equalTo(now()))->toBeTrue();
    });

    it('keeps the original date when an unpublished entry is published again', function (): void {
        $entry = Entry::factory()->published()->create();
        $firstPublished = $entry->published_at;
        app(UnpublishEntry::class)->handle($entry);

        expect(app(PublishEntry::class)->handle($entry)->published_at?->equalTo($firstPublished))->toBeTrue();
    });

    it('refuses to publish twice or to publish a trashed entry', function (): void {
        $published = Entry::factory()->published()->create();
        $trashed = Entry::factory()->draft()->create();
        $trashed->delete();

        expect(fn () => app(PublishEntry::class)->handle($published))->toThrow(InvalidEntryTransition::class, 'already published')
            ->and(fn () => app(PublishEntry::class)->handle($trashed))->toThrow(InvalidEntryTransition::class, 'trash');
        expect($trashed->refresh()->status)->toBe(EntryStatus::Draft);
        Event::assertNotDispatched(EntryPublished::class);
    });
});

describe('ScheduleEntry', function (): void {
    it('schedules a draft, stores the time in UTC and fires EntryScheduled', function (): void {
        $entry = Entry::factory()->draft()->create();
        // 09:00 in Tehran is 05:30 UTC.
        $at = CarbonImmutable::parse('2027-01-10 09:00', 'Asia/Tehran');

        $scheduled = app(ScheduleEntry::class)->handle($entry, $at);

        expect($scheduled->status)->toBe(EntryStatus::Scheduled)
            ->and(DB::table('entries')->where('id', $entry->id)->value('published_at'))->toBe('2027-01-10 05:30:00')
            ->and($scheduled->isPublished())->toBeFalse();
        Event::assertDispatched(EntryScheduled::class);
    });

    it('moves a scheduled entry to a new time', function (): void {
        $entry = Entry::factory()->scheduled()->create();
        $later = now()->addMonth();

        expect(app(ScheduleEntry::class)->handle($entry, $later)->published_at?->equalTo($later))->toBeTrue();
    });

    it('refuses a time that has passed, a published entry and a trashed one', function (): void {
        $draft = Entry::factory()->draft()->create();
        $published = Entry::factory()->published()->create();
        $trashed = Entry::factory()->draft()->create();
        $trashed->delete();

        expect(fn () => app(ScheduleEntry::class)->handle($draft, now()))->toThrow(InvalidEntryTransition::class, 'future')
            ->and(fn () => app(ScheduleEntry::class)->handle($draft, now()->subDay()))->toThrow(InvalidEntryTransition::class)
            ->and(fn () => app(ScheduleEntry::class)->handle($published, now()->addDay()))->toThrow(InvalidEntryTransition::class, 'Unpublish')
            ->and(fn () => app(ScheduleEntry::class)->handle($trashed, now()->addDay()))->toThrow(InvalidEntryTransition::class);
        expect($draft->refresh()->status)->toBe(EntryStatus::Draft);
        Event::assertNotDispatched(EntryScheduled::class);
    });
});

describe('UnpublishEntry', function (): void {
    it('turns a published entry back into a draft, keeping its date', function (): void {
        $entry = Entry::factory()->published()->create();
        $date = $entry->published_at;

        $draft = app(UnpublishEntry::class)->handle($entry);

        expect($draft->status)->toBe(EntryStatus::Draft)
            ->and($draft->published_at?->equalTo($date))->toBeTrue()
            ->and(Entry::query()->published()->count())->toBe(0);
        Event::assertDispatched(EntryUnpublished::class);
    });

    it('cancels a schedule', function (): void {
        $entry = Entry::factory()->scheduled()->create();

        $draft = app(UnpublishEntry::class)->handle($entry);

        expect($draft->status)->toBe(EntryStatus::Draft)
            ->and($draft->published_at)->toBeNull();
    });

    it('refuses a draft or a trashed entry', function (): void {
        $draft = Entry::factory()->draft()->create();
        $trashed = Entry::factory()->published()->create();
        $trashed->delete();

        expect(fn () => app(UnpublishEntry::class)->handle($draft))->toThrow(InvalidEntryTransition::class)
            ->and(fn () => app(UnpublishEntry::class)->handle($trashed))->toThrow(InvalidEntryTransition::class);
        Event::assertNotDispatched(EntryUnpublished::class);
    });
});

describe('TrashEntry and RestoreEntry', function (): void {
    it('trashes an entry, keeping its status, and fires EntryTrashed', function (): void {
        $entry = Entry::factory()->published()->create();

        app(TrashEntry::class)->handle($entry);

        $trashed = Entry::withTrashed()->findOrFail($entry->id);
        expect($trashed->trashed())->toBeTrue()
            ->and($trashed->status)->toBe(EntryStatus::Published)
            ->and(Entry::query()->published()->count())->toBe(0);
        Event::assertDispatched(EntryTrashed::class);
    });

    it('refuses to trash twice', function (): void {
        $entry = Entry::factory()->create();
        app(TrashEntry::class)->handle($entry);

        expect(fn () => app(TrashEntry::class)->handle($entry))->toThrow(InvalidEntryTransition::class);
        Event::assertDispatchedTimes(EntryTrashed::class, 1);
    });

    it('restores an entry as it was and fires EntryRestored', function (): void {
        $entry = Entry::factory()->published()->create();
        app(TrashEntry::class)->handle($entry);

        $restored = app(RestoreEntry::class)->handle($entry);

        expect($restored->trashed())->toBeFalse()
            ->and($restored->status)->toBe(EntryStatus::Published)
            ->and(Entry::query()->published()->count())->toBe(1);
        Event::assertDispatched(EntryRestored::class);
    });

    it('restores a scheduled entry whose time passed in the trash as a draft', function (): void {
        $entry = Entry::factory()->scheduled()->create(['published_at' => now()->addHour()]);
        app(TrashEntry::class)->handle($entry);
        $this->travel(2)->hours();

        $restored = app(RestoreEntry::class)->handle($entry);

        expect($restored->status)->toBe(EntryStatus::Draft)
            ->and($restored->published_at)->toBeNull();
    });

    it('keeps a schedule that is still in the future', function (): void {
        $entry = Entry::factory()->scheduled()->create(['published_at' => now()->addDay()]);
        app(TrashEntry::class)->handle($entry);

        expect(app(RestoreEntry::class)->handle($entry)->status)->toBe(EntryStatus::Scheduled);
    });

    it('refuses to restore an entry that is not in the trash', function (): void {
        expect(fn () => app(RestoreEntry::class)->handle(Entry::factory()->create()))->toThrow(InvalidEntryTransition::class, 'not in the trash');
        Event::assertNotDispatched(EntryRestored::class);
    });
});

describe('events and errors', function (): void {
    it('fires nothing when the surrounding transaction is rolled back', function (): void {
        $entry = Entry::factory()->draft()->create();

        try {
            DB::transaction(function () use ($entry): void {
                app(PublishEntry::class)->handle($entry);

                throw new RuntimeException('rolled back');
            });
        } catch (RuntimeException) {
        }

        expect($entry->refresh()->status)->toBe(EntryStatus::Draft);
        Event::assertNotDispatched(EntryPublished::class);
    });

    it('answers an invalid transition with 422 and a machine code', function (): void {
        $response = InvalidEntryTransition::trashed()->render();

        expect($response->getStatusCode())->toBe(422)
            ->and($response->getData(true))->toMatchArray(['code' => 'invalid_transition']);
    });
});
