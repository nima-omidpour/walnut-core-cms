<?php

declare(strict_types=1);

use App\Core\Content\Actions\GenerateEntrySlug;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function entrySlug(string $title, string $type = ContentType::POST, Locale $locale = Locale::Fa, ?int $ignore = null): string
{
    return app(GenerateEntrySlug::class)->handle($title, $type, $locale, $ignore);
}

it('makes a normalised slug from a Persian title', function (): void {
    expect(entrySlug('راهنمای انتخاب بیمه برای كسب‌وکارهای کوچک'))
        ->toBe('راهنمای-انتخاب-بیمه-برای-کسب-وکارهای-کوچک');
});

it('adds a number when the slug is taken in the same type and locale', function (): void {
    Entry::factory()->post()->create(['slug' => 'درباره-ما']);
    Entry::factory()->post()->create(['slug' => 'درباره-ما-2']);

    expect(entrySlug('درباره ما'))->toBe('درباره-ما-3');
});

it('treats Arabic and Persian spellings as the same slug', function (): void {
    Entry::factory()->post()->create(['slug' => 'کتاب-علی']);

    expect(entrySlug('كتاب علي'))->toBe('کتاب-علی-2');
});

it('does not count slugs of other types or locales', function (): void {
    Entry::factory()->page()->create(['slug' => 'about']);
    Entry::factory()->post()->inLocale(Locale::En)->create(['slug' => 'about']);

    expect(entrySlug('About'))->toBe('about');
});

it('counts trashed entries, which keep their slug for restoring', function (): void {
    Entry::factory()->post()->create(['slug' => 'about'])->delete();

    expect(entrySlug('About'))->toBe('about-2');
});

it('lets an entry keep its own slug when it is edited', function (): void {
    $entry = Entry::factory()->post()->create(['slug' => 'about']);

    expect(entrySlug('About', ignore: $entry->id))->toBe('about');
});

it('falls back to the type when the title has nothing usable', function (): void {
    expect(entrySlug('🎉 !!!'))->toBe('post');

    Entry::factory()->post()->create(['slug' => 'post']);
    expect(entrySlug('؟؟؟'))->toBe('post-2')
        ->and(entrySlug('🎉', ContentType::PAGE))->toBe('page');
});

it('keeps long slugs unique and within the column size', function (): void {
    $title = str_repeat('بیمه ', 60);
    $first = entrySlug($title);
    Entry::factory()->post()->create(['slug' => $first]);

    $second = entrySlug($title);
    Entry::factory()->post()->create(['slug' => $second]);

    $third = entrySlug($title);

    expect(mb_strlen($first))->toBeLessThanOrEqual(190)
        ->and(mb_strlen($second))->toBeLessThanOrEqual(190)
        ->and(mb_strlen($third))->toBeLessThanOrEqual(190)
        ->and($second)->toEndWith('-2')
        ->and($third)->toEndWith('-3')
        ->and(array_unique([$first, $second, $third]))->toHaveCount(3);
});

it('produces slugs the database accepts', function (): void {
    foreach (['سلام دنیا', 'سلام، دنیا!', 'سلام   دنیا'] as $title) {
        Entry::factory()->post()->create(['title' => $title, 'slug' => entrySlug($title)]);
    }

    expect(Entry::query()->orderBy('id')->pluck('slug')->all())
        ->toBe(['سلام-دنیا', 'سلام-دنیا-2', 'سلام-دنیا-3']);
});
