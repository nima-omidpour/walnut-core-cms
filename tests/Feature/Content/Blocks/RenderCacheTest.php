<?php

declare(strict_types=1);

use App\Core\Content\Actions\RenderEntryContent;
use App\Core\Content\Actions\TrashEntry;
use App\Core\Content\Actions\UpdateEntry;
use App\Core\Content\Models\Entry;
use App\Core\Themes\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['walnut.themes.active' => 'default']);
    app(ThemeManager::class)->boot();
});

afterEach(fn () => File::deleteDirectory(themeFixturesPath()));

function entryWithParagraph(string $text): Entry
{
    return Entry::factory()->create(['content' => [blockNode('paragraph', ['text' => richText($text)], id: 'paragraph-01')]]);
}

/** Changes the stored content behind the model's back, keeping updated_at, so only the cache can explain old output. */
function changeContentQuietly(Entry $entry, string $text): void
{
    DB::table('entries')->where('id', $entry->id)->update([
        'content' => json_encode([blockNode('paragraph', ['text' => richText($text)], id: 'paragraph-01')]),
    ]);
}

function renderedEntry(Entry $entry): string
{
    return trim(app(RenderEntryContent::class)->handle($entry->fresh() ?? $entry)->toHtml());
}

it('renders an entry once and serves the cached HTML after that', function (): void {
    $entry = entryWithParagraph('اول');

    expect(renderedEntry($entry))->toBe('<p class="wb-block wb-paragraph">اول</p>')
        ->and(Cache::has(RenderEntryContent::key($entry->id)))->toBeTrue();

    changeContentQuietly($entry, 'دوم');

    // A cache hit: the stored change is not rendered yet.
    expect(renderedEntry($entry))->toBe('<p class="wb-block wb-paragraph">اول</p>');
});

it('clears the cached HTML when the entry is saved', function (): void {
    $entry = entryWithParagraph('اول');
    renderedEntry($entry);

    app(UpdateEntry::class)->handle($entry, ['content' => [blockNode('paragraph', ['text' => richText('دوم')], id: 'paragraph-01')]]);

    expect(Cache::has(RenderEntryContent::key($entry->id)))->toBeFalse()
        ->and(renderedEntry($entry))->toBe('<p class="wb-block wb-paragraph">دوم</p>');
});

it('clears the cached HTML when the entry is trashed', function (): void {
    $entry = entryWithParagraph('اول');
    renderedEntry($entry);

    app(TrashEntry::class)->handle($entry);

    expect(Cache::has(RenderEntryContent::key($entry->id)))->toBeFalse();
});

it('renders again when the theme changes', function (): void {
    $entry = entryWithParagraph('اول');
    renderedEntry($entry);
    changeContentQuietly($entry, 'دوم');

    makeTheme('other', ['name' => 'Other', 'version' => '1.0.0'], [
        'blocks.paragraph' => '<div class="other">{{ $block->richText(\'text\') }}</div>',
    ]);
    useThemes('other');

    expect(renderedEntry($entry))->toBe('<div class="other">دوم</div>');
});

it('renders again when the language changes', function (): void {
    $entry = entryWithParagraph('اول');
    app()->setLocale('fa');
    renderedEntry($entry);
    changeContentQuietly($entry, 'دوم');

    app()->setLocale('en');

    expect(renderedEntry($entry))->toBe('<p class="wb-block wb-paragraph">دوم</p>');
});
