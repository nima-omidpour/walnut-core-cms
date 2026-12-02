<?php

declare(strict_types=1);

use App\Core\Content\Actions\PublishDueEntries;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Jobs\PublishScheduledEntries;
use App\Core\Content\Models\Entry;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Event::fake([EntryPublished::class]);
    // Whole seconds: the database stores timestamps without fractions.
    $this->freezeSecond();
});

it('publishes scheduled entries whose time has come and leaves the rest', function (): void {
    $due = Entry::factory()->scheduled()->create(['published_at' => now()->subMinute()]);
    $dueNow = Entry::factory()->scheduled()->create(['published_at' => now()]);
    $future = Entry::factory()->scheduled()->create(['published_at' => now()->addMinute()]);
    $draft = Entry::factory()->draft()->create();
    $trashed = Entry::factory()->scheduled()->create(['published_at' => now()->subHour()]);
    $trashed->delete();

    PublishScheduledEntries::dispatchSync();

    expect($due->refresh()->status)->toBe(EntryStatus::Published)
        ->and($dueNow->refresh()->status)->toBe(EntryStatus::Published)
        ->and($future->refresh()->status)->toBe(EntryStatus::Scheduled)
        ->and($draft->refresh()->status)->toBe(EntryStatus::Draft)
        ->and(Entry::withTrashed()->findOrFail($trashed->id)->status)->toBe(EntryStatus::Scheduled);
    Event::assertDispatchedTimes(EntryPublished::class, 2);
});

it('keeps the scheduled time as the publish date', function (): void {
    $time = now()->subMinutes(3);
    $entry = Entry::factory()->scheduled()->create(['published_at' => $time]);

    PublishScheduledEntries::dispatchSync();

    expect($entry->refresh()->published_at?->equalTo($time))->toBeTrue()
        ->and($entry->isPublished())->toBeTrue();
});

it('is safe to run twice: nothing is published or announced twice', function (): void {
    Entry::factory()->scheduled()->count(3)->create(['published_at' => now()->subMinute()]);

    $first = app(PublishDueEntries::class)->handle();
    $second = app(PublishDueEntries::class)->handle();

    expect($first)->toBe(3)
        ->and($second)->toBe(0)
        ->and(Entry::query()->published()->count())->toBe(3);
    Event::assertDispatchedTimes(EntryPublished::class, 3);
});

it('publishes a future entry once its time arrives', function (): void {
    $entry = Entry::factory()->scheduled()->create(['published_at' => now()->addMinutes(5)]);

    PublishScheduledEntries::dispatchSync();
    expect($entry->refresh()->status)->toBe(EntryStatus::Scheduled);

    $this->travel(5)->minutes();
    PublishScheduledEntries::dispatchSync();

    expect($entry->refresh()->status)->toBe(EntryStatus::Published);
});

it('runs every minute from the scheduler, without overlapping', function (): void {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (ScheduledEvent $event): bool => $event->description === 'publish-scheduled-entries');

    expect($event)->not->toBeNull()
        ->and($event?->expression)->toBe('* * * * *')
        ->and($event?->withoutOverlapping)->toBeTrue();
});

it('publishes due entries through `php artisan schedule:run`', function (): void {
    $entry = Entry::factory()->scheduled()->create(['published_at' => now()->subMinute()]);

    $this->artisan('schedule:run')->assertSuccessful();

    expect($entry->refresh()->status)->toBe(EntryStatus::Published);
});
