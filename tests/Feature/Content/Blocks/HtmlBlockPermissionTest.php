<?php

declare(strict_types=1);

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\ContentActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->setLocale('en');
    seedRoles();
});

const HTML_ENTRIES = '/api/admin/v1/entries';

/**
 * @return list<array{event: string|null, causer_id: mixed, subject_id: mixed, properties: array<string, mixed>}>
 */
function contentActivity(): array
{
    return Activity::query()->where('log_name', ContentActivity::LOG_NAME)->orderBy('id')->get()
        ->map(fn (Activity $activity): array => [
            'event' => $activity->event,
            'causer_id' => $activity->causer_id,
            'subject_id' => $activity->subject_id,
            'properties' => $activity->properties->toArray(),
        ])->all();
}

describe('adding an HTML block', function (): void {
    it('is refused without content.html, and the attempt is logged', function (): void {
        $editor = userWithRole('Editor');
        $log = Log::spy();

        signedIn($editor, confirmed: false)->json('POST', HTML_ENTRIES, [
            'type' => 'page',
            'title' => 'x',
            'content' => [blockNode('paragraph', ['text' => richText('ok')]), blockNode('html', ['html' => '<p>x</p>'], id: 'html-block-01')],
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors', ['content.1.type' => ['You may not add or change this kind of block.']]);

        expect(Entry::query()->count())->toBe(0)
            ->and(contentActivity())->toBe([[
                'event' => ContentActivity::RESTRICTED_BLOCK_DENIED,
                'causer_id' => $editor->id,
                'subject_id' => null,
                'properties' => ['block_id' => 'html-block-01', 'block_type' => 'html'],
            ]]);
        $log->shouldHaveReceived('warning')->once();
    });

    it('is refused inside columns too', function (): void {
        signedIn(userWithRole('Editor'), confirmed: false)->json('POST', HTML_ENTRIES, [
            'type' => 'page',
            'title' => 'x',
            'content' => [blockNode('columns', ['layout' => '50-50'], [
                blockNode('column', [], [blockNode('html', ['html' => '<p>x</p>'])]),
                blockNode('column', [], []),
            ])],
        ])->assertStatus(422)->assertJsonValidationErrors('content.0.children.0.children.0.type');
    });

    it('is allowed with content.html; the HTML is sanitised and the change logged', function (): void {
        $admin = userWithRole('Admin');

        $response = signedIn($admin, confirmed: false)->json('POST', HTML_ENTRIES, [
            'type' => 'page',
            'title' => 'x',
            'content' => [blockNode('html', ['html' => '<p onclick="steal()">سلام</p><script>x()</script>'], id: 'html-block-01')],
        ])->assertCreated();

        expect($response->json('data.content.0.attrs.html'))->toBe('<p>سلام</p>')
            ->and(contentActivity())->toBe([[
                'event' => ContentActivity::RESTRICTED_BLOCK_CHANGED,
                'causer_id' => $admin->id,
                'subject_id' => $response->json('data.id'),
                'properties' => ['block_id' => 'html-block-01', 'block_type' => 'html', 'before' => null, 'after' => ['html' => '<p>سلام</p>']],
            ]]);
    });
});

/** A page by an Editor with a paragraph and an HTML block an Admin added earlier. */
function pageWithHtmlBlock(): Entry
{
    return Entry::factory()->for(userWithRole('Editor'), 'author')->create(['content' => [
        blockNode('paragraph', ['text' => richText('قبلی')], id: 'paragraph-01'),
        blockNode('html', ['html' => '<p>نقشه</p>'], id: 'html-block-01'),
    ]]);
}

describe('a page that already has an HTML block', function (): void {
    it('can be edited by an editor without content.html when the HTML block is left as it is', function (): void {
        $entry = pageWithHtmlBlock();
        $browser = signedIn($entry->author, confirmed: false);
        $content = $browser->json('GET', HTML_ENTRIES."/{$entry->id}")->json('data.content');
        $content[0]['attrs']['text'] = richText('جدید');
        // Moved, too: the order is not a change to the block.
        $content = array_reverse($content);

        $browser->json('PATCH', HTML_ENTRIES."/{$entry->id}", ['content' => $content])->assertOk();

        expect($entry->fresh()?->content[0]['attrs'])->toBe(['html' => '<p>نقشه</p>'])
            ->and(contentActivity())->toBe([]);
    });

    it('refuses a change to the HTML block without content.html, logs it, and keeps the page as it was', function (): void {
        $entry = pageWithHtmlBlock();
        $browser = signedIn($entry->author, confirmed: false);
        $content = $browser->json('GET', HTML_ENTRIES."/{$entry->id}")->json('data.content');
        $content[0]['attrs']['text'] = richText('جدید');
        $content[1]['attrs']['html'] = '<iframe src="https://evil.example"></iframe>';

        $browser->json('PATCH', HTML_ENTRIES."/{$entry->id}", ['content' => $content])
            ->assertStatus(422)
            ->assertJsonValidationErrors('content.1.type');

        expect($entry->fresh()?->content[1]['attrs']['html'])->toBe('<p>نقشه</p>')
            ->and($entry->fresh()?->content[0]['attrs']['text'])->toBe(richText('قبلی'))
            // Logged although the save was rolled back.
            ->and(array_column(contentActivity(), 'event'))->toBe([ContentActivity::RESTRICTED_BLOCK_DENIED])
            ->and(contentActivity()[0]['subject_id'])->toBe($entry->id);
    });

    it('lets an editor remove the HTML block, and logs the removal', function (): void {
        $entry = pageWithHtmlBlock();
        $browser = signedIn($entry->author, confirmed: false);
        $content = $browser->json('GET', HTML_ENTRIES."/{$entry->id}")->json('data.content');

        $browser->json('PATCH', HTML_ENTRIES."/{$entry->id}", ['content' => [$content[0]]])->assertOk();

        expect(contentActivity())->toHaveCount(1)
            ->and(contentActivity()[0]['properties'])->toBe([
                'block_id' => 'html-block-01', 'block_type' => 'html', 'before' => ['html' => '<p>نقشه</p>'], 'after' => null,
            ]);
    });

    it('logs an admin change with the before and after HTML', function (): void {
        $entry = pageWithHtmlBlock();
        $admin = userWithRole('Admin');
        $browser = signedIn($admin, confirmed: false);
        $content = $browser->json('GET', HTML_ENTRIES."/{$entry->id}")->json('data.content');
        $content[1]['attrs']['html'] = '<p>نقشه جدید</p>';

        $browser->json('PATCH', HTML_ENTRIES."/{$entry->id}", ['content' => $content])->assertOk();

        expect(contentActivity())->toBe([[
            'event' => ContentActivity::RESTRICTED_BLOCK_CHANGED,
            'causer_id' => $admin->id,
            'subject_id' => $entry->id,
            'properties' => ['block_id' => 'html-block-01', 'block_type' => 'html', 'before' => ['html' => '<p>نقشه</p>'], 'after' => ['html' => '<p>نقشه جدید</p>']],
        ]]);
    });
});

it('tells the editor which blocks need a permission', function (): void {
    /** @var list<array<string, mixed>> $data */
    $data = signedIn(userWithRole('Author'), confirmed: false)->json('GET', '/api/admin/v1/blocks')->json('data');
    $types = collect($data)->keyBy('name');

    expect($types['html']['permission'])->toBe('content.html')
        ->and($types['paragraph']['permission'])->toBeNull();
});
