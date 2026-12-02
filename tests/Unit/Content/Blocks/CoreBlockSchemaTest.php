<?php

declare(strict_types=1);

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockValidator;
use App\Core\Content\Blocks\Types\VideoBlock;
use App\Core\Content\Blocks\VideoProviders;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(fn () => app()->setLocale('en'));

/**
 * @param  array<mixed>  $blocks
 * @return array<string, list<string>>
 */
function coreBlockErrors(array $blocks): array
{
    return app(BlockValidator::class)->validate($blocks)->errors;
}

/**
 * Columns with one column per layout part, each holding the given blocks.
 *
 * @param  list<list<array<string, mixed>>>  $columns
 * @return array<string, mixed>
 */
function columnsNode(string $layout, array $columns): array
{
    return blockNode('columns', ['layout' => $layout], array_map(fn (array $children) => blockNode('column', [], $children), $columns));
}

it('accepts every core block with its defaults', function (): void {
    $types = array_filter(app(BlockRegistry::class)->all(), fn ($type) => $type->parents() === null && $type->name() !== 'columns');
    $blocks = array_values(array_map(fn ($type) => blockNode($type->name()), $types));

    expect(coreBlockErrors([...$blocks, columnsNode('50-50', [[], []])]))->toBe([]);
});

describe('columns', function (): void {
    it('hold one column per layout part, and blocks inside the columns', function (): void {
        expect(coreBlockErrors([columnsNode('33-33-33', [[blockNode('paragraph', ['text' => richText('یک')])], [blockNode('image')], []])]))->toBe([]);
    });

    it('need as many columns as the layout has parts', function (): void {
        expect(coreBlockErrors([columnsNode('33-67', [[], [], []])]))
            ->toBe(['content.0.children' => ['This layout needs 2 columns.']]);
    });

    it('hold only columns', function (): void {
        expect(coreBlockErrors([blockNode('columns', [], [blockNode('column'), blockNode('paragraph')])]))
            ->toHaveKey('content.0.children.1.type', ['This block cannot be placed here.']);
    });

    it('cannot be placed inside a column', function (): void {
        expect(coreBlockErrors([columnsNode('50-50', [[columnsNode('50-50', [[], []])], []])]))
            ->toHaveKey('content.0.children.0.children.0.type', ['This block cannot be placed here.']);
    });

    it('have columns that exist only inside them', function (): void {
        expect(coreBlockErrors([blockNode('column')]))->toBe(['content.0.type' => ['This block cannot be placed here.']]);
    });
});

describe('video', function (): void {
    it('allows only the configured providers, Aparat by default', function (): void {
        config(['walnut.video_providers' => ['youtube', 'unknown', 'aparat']]);
        expect(VideoProviders::enabled())->toBe(['youtube', 'aparat']);

        config(['walnut.video_providers' => ['unknown']]);
        expect(VideoProviders::enabled())->toBe(['aparat'])
            ->and((new VideoBlock)->field('provider')?->getOptions())->toBe(['aparat']);
    });

    it('checks the video id against the provider', function (): void {
        expect(coreBlockErrors([blockNode('video', ['provider' => 'aparat', 'video_id' => 'abC12'])]))->toBe([])
            ->and(coreBlockErrors([blockNode('video', ['provider' => 'aparat', 'video_id' => 'a-b'])]))
            ->toBe(['content.0.attrs.video_id' => ['This is not a valid video for the chosen provider.']])
            ->and(coreBlockErrors([blockNode('video', ['provider' => 'youtube', 'video_id' => 'dQw4w9WgXcQ'])]))
            ->toHaveKey('content.0.attrs.provider');
    });

    it('never stores embed code', function (): void {
        expect(coreBlockErrors([blockNode('video', ['video_id' => '<iframe src="https://evil.example">'])]))
            ->toHaveKey('content.0.attrs.video_id')
            ->and(coreBlockErrors([blockNode('video', ['embed' => '<iframe>'])]))
            ->toHaveKey('content.0.attrs.embed');
    });
});

describe('lists', function (): void {
    it('check each gallery image and FAQ item', function (): void {
        expect(coreBlockErrors([
            blockNode('gallery', ['images' => [['media_id' => 4, 'alt' => 'لوگو'], ['alt' => 'بدون تصویر']]]),
            blockNode('faq', ['items' => [['question' => 'چرا؟', 'answer' => richText('چون')], ['question' => '', 'answer' => [], 'extra' => 1]]]),
        ]))->toBe([
            'content.0.attrs.images.1.media_id' => ['This field is required.'],
            'content.1.attrs.items.1.question' => ['This field is required.'],
            'content.1.attrs.items.1.extra' => ['This field is not part of this block.'],
        ]);
    });

    it('limit their length', function (): void {
        $images = array_map(fn (int $id) => ['media_id' => $id], range(1, 61));

        expect(coreBlockErrors([blockNode('gallery', ['images' => $images])]))
            ->toBe(['content.0.attrs.images' => ['This list may not have more than 60 items.']]);
    });
});

it('refuses unsafe links in the call to action and image blocks', function (): void {
    expect(array_keys(coreBlockErrors([
        blockNode('cta', ['button_url' => 'javascript:alert(1)']),
        blockNode('image', ['media_id' => 1, 'link' => 'data:text/html,x']),
    ])))->toBe(['content.0.attrs.button_url', 'content.1.attrs.link']);
});
