<?php

declare(strict_types=1);

use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\ChildBlocks;
use App\Core\Content\Blocks\Exceptions\DuplicateBlockType;
use App\Core\Content\Blocks\Exceptions\InvalidBlockType;
use App\Core\Content\Blocks\Exceptions\UnknownBlockType;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\Types\ButtonBlock;
use App\Core\Content\Blocks\Types\HeadingBlock;
use Tests\Support\Blocks\CalloutBlock;
use Tests\TestCase;

uses(TestCase::class);

/**
 * A throwaway block type.
 *
 * @param  list<Field>  $fields
 * @param  array<int, Closure>  $migrations
 */
function makeBlockType(string $name, int $version = 1, array $fields = [], array $migrations = [], ?ChildBlocks $children = null): BlockType
{
    return new class($name, $version, $fields, $migrations, $children) extends BlockType
    {
        /**
         * @param  list<Field>  $fieldList
         * @param  array<int, Closure>  $migrationList
         */
        public function __construct(
            private readonly string $blockName,
            private readonly int $blockVersion,
            private readonly array $fieldList,
            private readonly array $migrationList,
            private readonly ?ChildBlocks $childRule,
        ) {}

        public function name(): string
        {
            return $this->blockName;
        }

        public function label(): string
        {
            return $this->blockName;
        }

        public function version(): int
        {
            return $this->blockVersion;
        }

        protected function defineFields(): array
        {
            return $this->fieldList;
        }

        public function migrations(): array
        {
            /** @var array<int, Closure(array<string, mixed>): array<string, mixed>> */
            return $this->migrationList;
        }

        public function children(): ?ChildBlocks
        {
            return $this->childRule;
        }
    };
}

it('registers the core blocks when the app starts', function (): void {
    $registry = app(BlockRegistry::class);

    expect($registry->get('heading'))->toBeInstanceOf(HeadingBlock::class)
        ->and($registry->get('button'))->toBeInstanceOf(ButtonBlock::class)
        ->and(array_map(fn (BlockType $type) => $type->name(), $registry->all()))->toBe([
            'paragraph', 'heading', 'image', 'gallery', 'video', 'button', 'columns', 'column',
            'quote', 'html', 'faq', 'cta', 'divider',
        ]);
});

it('rejects parent and excluded names that are not block names', function (): void {
    (new BlockRegistry)->register(makeBlockType('grid', children: new ChildBlocks(except: ['Bad Name'])));
})->throws(InvalidBlockType::class, '"Bad Name" is not a block name');

it('finds registered block types and keeps their order', function (): void {
    $registry = new BlockRegistry;
    $registry->register(new HeadingBlock);
    $registry->register(new CalloutBlock);

    expect($registry->has('test/callout'))->toBeTrue()
        ->and($registry->has('button'))->toBeFalse()
        ->and($registry->find('button'))->toBeNull()
        ->and(array_map(fn (BlockType $type) => $type->name(), $registry->all()))->toBe(['heading', 'test/callout']);
});

it('rejects an unknown block type', function (): void {
    (new BlockRegistry)->get('slider');
})->throws(UnknownBlockType::class, 'No block type "slider" is registered.');

it('rejects a second block type with the same name', function (): void {
    $registry = new BlockRegistry;
    $registry->register(new HeadingBlock);

    $registry->register(makeBlockType('heading'));
})->throws(DuplicateBlockType::class, 'A block type named "heading" is already registered.');

it('keeps the first block type when a duplicate is refused', function (): void {
    $registry = new BlockRegistry;
    $registry->register(new HeadingBlock);

    try {
        $registry->register(makeBlockType('heading'));
    } catch (DuplicateBlockType) {
    }

    expect($registry->get('heading'))->toBeInstanceOf(HeadingBlock::class);
});

it('rejects names that are not lower-case words with an optional module prefix', function (string $name): void {
    (new BlockRegistry)->register(makeBlockType($name));
})->throws(InvalidBlockType::class)->with([
    'upper case' => 'Heading',
    'underscore' => 'call_to_action',
    'two slashes' => 'shop/grid/item',
    'dot' => 'shop.grid',
    'leading dash' => '-heading',
    'empty' => '',
]);

it('accepts dashed and module-prefixed names', function (): void {
    $registry = new BlockRegistry;
    $registry->register(makeBlockType('call-to-action'));
    $registry->register(makeBlockType('shop/product-grid'));

    expect($registry->has('call-to-action'))->toBeTrue()->and($registry->has('shop/product-grid'))->toBeTrue();
});

it('rejects a version below 1', function (): void {
    (new BlockRegistry)->register(makeBlockType('quote', 0));
})->throws(InvalidBlockType::class, 'the version must be 1 or higher');

it('needs one migration from each older version', function (array $migrations): void {
    (new BlockRegistry)->register(makeBlockType('quote', 3, migrations: $migrations));
})->throws(InvalidBlockType::class, 'version 3 needs a migration from each of the versions [1, 2]')->with([
    'none' => [[]],
    'a gap' => [[1 => fn (array $b) => $b]],
    'an extra one' => [[1 => fn (array $b) => $b, 2 => fn (array $b) => $b, 3 => fn (array $b) => $b]],
]);

it('rejects two fields with the same name', function (): void {
    (new BlockRegistry)->register(makeBlockType('quote', fields: [Field::string('text'), Field::text('text')]));
})->throws(InvalidBlockType::class, 'declares the same field name twice');

it('rejects allowed children that are not block names', function (): void {
    (new BlockRegistry)->register(makeBlockType('grid', children: new ChildBlocks(['Heading'])));
})->throws(InvalidBlockType::class, '"Heading" is not a block name');

it('rejects bad field definitions when they are declared', function (): void {
    Field::string('Bad Name');
})->throws(LogicException::class);

it('rejects enum fields without distinct options', function (): void {
    Field::enum('size', ['a', 'a']);
})->throws(LogicException::class);
