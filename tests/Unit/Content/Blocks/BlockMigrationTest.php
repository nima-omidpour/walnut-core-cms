<?php

declare(strict_types=1);

use App\Core\Content\Actions\PrepareEntryContent;
use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\Field;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    app()->setLocale('en');
    registerTestBlocks();
});

/**
 * A callout as version 1 stored it (see Tests\Support\Blocks\CalloutBlock).
 *
 * @return array<string, mixed>
 */
function calloutV1(string $id = 'callout-0001', string $type = 'alert', string $text = 'مراقب باشید'): array
{
    return ['id' => $id, 'type' => 'test/callout', 'v' => 1, 'attrs' => ['type' => $type, 'text' => $text]];
}

it('upgrades an old block step by step to the current version', function (): void {
    expect(app(BlockMigrator::class)->upgrade([calloutV1()]))->toBe([[
        'id' => 'callout-0001',
        'type' => 'test/callout',
        'v' => 3,
        'attrs' => ['text' => [['type' => 'text', 'text' => 'مراقب باشید']], 'tone' => 'warning', 'title' => ''],
    ]]);
});

it('starts from the version a block was saved with', function (): void {
    $v2 = ['id' => 'callout-0002', 'type' => 'test/callout', 'v' => 2, 'attrs' => ['tone' => 'note', 'text' => 'x']];

    expect(app(BlockMigrator::class)->upgrade([$v2])[0])->toMatchArray([
        'v' => 3,
        'attrs' => ['tone' => 'note', 'text' => [['type' => 'text', 'text' => 'x']], 'title' => ''],
    ]);
});

it('treats a block without a version as version 1', function (): void {
    $block = calloutV1(type: 'info');
    unset($block['v']);

    expect(app(BlockMigrator::class)->upgrade([$block])[0]['attrs']['tone'])->toBe('note');
});

it('upgrades blocks inside containers', function (): void {
    $row = blockNode('test/row', [], [calloutV1()]);

    expect(app(BlockMigrator::class)->upgrade([$row])[0]['children'][0]['v'])->toBe(3);
});

it('leaves current, unknown, newer and malformed blocks as they are', function (): void {
    $blocks = [
        blockNode('heading', ['text' => richText('x')]),
        ['id' => 'slider-0001', 'type' => 'gallery/slider', 'v' => 1, 'children' => [calloutV1()]],
        ['id' => 'callout-0009', 'type' => 'test/callout', 'v' => 7, 'attrs' => []],
        ['id' => 'callout-0010', 'type' => 'test/callout', 'v' => '1', 'attrs' => []],
        'not a block',
    ];

    expect(app(BlockMigrator::class)->upgrade($blocks))->toBe($blocks);
});

it('stops on a migration that does not return a block', function (): void {
    $type = new class extends BlockType
    {
        public function name(): string
        {
            return 'broken';
        }

        public function label(): string
        {
            return 'Broken';
        }

        public function version(): int
        {
            return 2;
        }

        protected function defineFields(): array
        {
            return [Field::string('text')];
        }

        public function migrations(): array
        {
            // @phpstan-ignore return.type (deliberately wrong)
            return [1 => fn (array $block) => null];
        }
    };
    app(BlockRegistry::class)->register($type);

    app(BlockMigrator::class)->upgrade([['id' => 'broken-0001', 'type' => 'broken', 'v' => 1, 'attrs' => []]]);
})->throws(LogicException::class, 'The "broken" block migration from version 1 did not return a block.');

it('stores old blocks in the current format when content is saved', function (): void {
    $content = app(PrepareEntryContent::class)->handle([calloutV1(), ['type' => 'heading', 'v' => 1, 'attrs' => ['text' => richText('بدون شناسه')]]]);

    expect($content->blocks[0])->toBe([
        'id' => 'callout-0001',
        'type' => 'test/callout',
        'v' => 3,
        'attrs' => ['tone' => 'warning', 'title' => '', 'text' => [['type' => 'text', 'text' => 'مراقب باشید']]],
    ])
        // A block without an id gets one.
        ->and($content->blocks[1]['id'])->toMatch('/^[A-Za-z0-9]{12}$/');
});

it('reports every problem at once, after upgrading', function (): void {
    try {
        app(PrepareEntryContent::class)->handle([
            calloutV1(type: 'alert'),
            blockNode('heading', ['level' => 9]),
            blockNode('button', ['url' => 'javascript:alert(1)']),
        ]);
        $this->fail('The content was accepted.');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe(['content.1.attrs.level', 'content.2.attrs.url']);
    }
});
