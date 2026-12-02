<?php

declare(strict_types=1);

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Data\BlockTypeData;
use App\Core\Content\Models\Entry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->setLocale('en');
    seedRoles();
});

/** The core block types as GET /blocks returns them; the admin's tests load this file. */
const CORE_BLOCKS_FIXTURE = 'resources/admin/src/features/blocks/fixtures/core-block-types.json';

it('lists the registered block types with their version and fields', function (): void {
    $response = signedIn(userWithRole('Author'), confirmed: false)->json('GET', '/api/admin/v1/blocks')->assertOk();

    /** @var list<array<string, mixed>> $data */
    $data = $response->json('data');
    $types = collect($data)->keyBy('name');

    expect($types->keys()->all())->toBe([
        'paragraph', 'heading', 'image', 'gallery', 'video', 'button', 'columns', 'column',
        'quote', 'html', 'faq', 'cta', 'divider',
    ])
        ->and($types['heading'])->toMatchArray(['name' => 'heading', 'version' => 1, 'label' => 'Heading', 'category' => 'text', 'children' => null, 'parents' => null])
        ->and($types['heading']['fields'][0])->toMatchArray([
            'name' => 'level', 'type' => 'enum', 'required' => false, 'default' => 2, 'options' => [2, 3, 4, 5, 6],
        ])
        ->and($types['heading']['fields'][1])->toMatchArray([
            'name' => 'text', 'type' => 'rich_text', 'max' => 300, 'marks' => ['bold', 'italic', 'code', 'link'],
        ])
        ->and($types['button']['fields'][1])->toMatchArray(['name' => 'url', 'type' => 'url', 'default' => ''])
        ->and($types['columns']['children'])->toBe(['allowed' => ['column'], 'except' => [], 'max' => 4])
        ->and($types['column']['parents'])->toBe(['columns'])
        ->and($types['column']['children'])->toBe(['allowed' => null, 'except' => ['columns', 'column'], 'max' => 50])
        ->and($types['faq']['fields'][0]['fields'][1])->toMatchArray(['name' => 'answer', 'type' => 'rich_text']);
});

it('includes block types that modules register', function (): void {
    registerTestBlocks();

    $response = signedIn(userWithRole('Author'), confirmed: false)->json('GET', '/api/admin/v1/blocks')->assertOk();

    $names = array_column($response->json('data'), 'name');

    expect(array_slice($names, -2))->toBe(['test/callout', 'test/row'])
        ->and($response->json('data.'.(count($names) - 1).'.children'))
        ->toBe(['allowed' => ['heading', 'button', 'test/callout', 'test/row'], 'except' => [], 'max' => 3]);
});

it('keeps the admin test fixture in step with the core block types', function (): void {
    $types = array_map(
        fn (BlockType $type): array => BlockTypeData::fromType($type)->toArray(),
        app(BlockRegistry::class)->all(),
    );
    $json = json_encode($types, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";

    if (getenv('WALNUT_WRITE_FIXTURES') === '1') {
        file_put_contents(base_path(CORE_BLOCKS_FIXTURE), $json);
    }

    expect(file_get_contents(base_path(CORE_BLOCKS_FIXTURE)))->toBe(
        $json,
        'The block fixture is out of date. Run: WALNUT_WRITE_FIXTURES=1 ./vendor/bin/pest --filter="admin test fixture"',
    );
});

describe('entry content', function (): void {
    it('is stored in its checked form, with defaults and ids filled in', function (): void {
        $response = signedIn(userWithRole('Editor'), confirmed: false)->json('POST', '/api/admin/v1/entries', [
            'type' => 'page',
            'title' => 'درباره ما',
            'content' => [
                ['type' => 'heading', 'v' => 1, 'attrs' => ['text' => richText('معرفی')]],
                blockNode('button', ['label' => 'تماس', 'url' => 'tel:+982100000000'], id: 'button-0001'),
            ],
        ])->assertCreated();

        $content = Entry::query()->findOrFail($response->json('data.id'))->content;

        expect($content[0]['id'])->toMatch('/^[A-Za-z0-9]{12}$/')
            ->and($content[0]['attrs'])->toBe(['level' => 2, 'text' => richText('معرفی'), 'anchor' => ''])
            ->and($content[1]['attrs'])->toBe(['label' => 'تماس', 'url' => 'tel:+982100000000', 'style' => 'primary', 'align' => 'start', 'new_tab' => false])
            ->and($response->json('data.content'))->toBe($content);
    });

    it('answers 422 with an error for each bad field, by path', function (): void {
        $response = signedIn(userWithRole('Editor'), confirmed: false)->json('POST', '/api/admin/v1/entries', [
            'type' => 'page',
            'title' => 'x',
            'content' => [
                blockNode('heading', ['level' => 7]),
                blockNode('button', ['url' => 'data:text/html,x', 'new_tab' => 'yes']),
            ],
        ])->assertStatus(422);

        expect(array_keys($response->json('errors')))->toBe(['content.0.attrs.level', 'content.1.attrs.url', 'content.1.attrs.new_tab'])
            ->and(Entry::query()->count())->toBe(0);
    });

    it('is shown to the editor upgraded to the current block versions', function (): void {
        registerTestBlocks();
        $entry = Entry::factory()->create(['content' => [
            ['id' => 'callout-0001', 'type' => 'test/callout', 'v' => 1, 'attrs' => ['type' => 'info', 'text' => 'نکته']],
        ]]);

        signedIn(userWithRole('Editor'), confirmed: false)->json('GET', "/api/admin/v1/entries/{$entry->id}")
            ->assertOk()
            ->assertJsonPath('data.content.0.v', 3)
            ->assertJsonPath('data.content.0.attrs.tone', 'note')
            ->assertJsonPath('data.content.0.attrs.text.0.text', 'نکته');

        // Reading never writes: the stored block is still version 1 until the entry is saved.
        expect($entry->fresh()?->content[0]['v'])->toBe(1);
    });

    it('keeps blocks of a switched-off module when the editor sends them back unchanged', function (): void {
        $editor = userWithRole('Editor');
        $slider = ['id' => 'slider-00001', 'type' => 'gallery/slider', 'v' => 2, 'attrs' => ['speed' => 3]];
        $entry = Entry::factory()->for($editor, 'author')->create(['content' => [$slider]]);
        $browser = signedIn($editor, confirmed: false);

        $loaded = $browser->json('GET', "/api/admin/v1/entries/{$entry->id}")->assertOk()->json('data.content');
        $browser->json('PATCH', "/api/admin/v1/entries/{$entry->id}", [
            'content' => [...$loaded, blockNode('heading', ['text' => richText('جدید')])],
        ])->assertOk();

        expect($entry->fresh()?->content[0])->toBe($slider);

        $browser->json('PATCH', "/api/admin/v1/entries/{$entry->id}", [
            'content' => [['id' => 'slider-00001', 'type' => 'gallery/slider', 'v' => 2, 'attrs' => ['speed' => 99]]],
        ])->assertStatus(422)->assertJsonValidationErrors('content.0.type');
    });
});
