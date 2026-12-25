<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use Closure;

/**
 * A kind of block (heading, button, ...). Core and modules subclass this and register an
 * instance with {@see BlockRegistry} (ADR 0007). A block type is pure description: its fields,
 * its version and how older versions are upgraded, which blocks it may contain, and the view
 * that renders it. Themes override that view without touching the block type.
 */
abstract class BlockType
{
    /** @var list<Field>|null */
    private ?array $fieldCache = null;

    /**
     * The stored `type`: lower-case words joined by dashes, with a module prefix and a slash for
     * blocks that do not come with the core (`shop/product-grid`).
     */
    abstract public function name(): string;

    /** The name editors see, already translated. */
    abstract public function label(): string;

    /**
     * @return list<Field>
     */
    abstract protected function defineFields(): array;

    /** Where the block appears in the block picker: text, media, design, layout or widgets. */
    public function category(): string
    {
        return 'text';
    }

    /**
     * The format version. Raise it when the stored attributes change, and add a migration
     * from the previous version.
     */
    public function version(): int
    {
        return 1;
    }

    /**
     * Upgrades from older versions, keyed by the version they upgrade from: the closure at key 1
     * turns a version 1 block into version 2. Each receives the whole stored block (`attrs`, and
     * `children` for containers) and returns it changed; the version number is set for it.
     * Migrations must be pure (no database or HTTP): they run on every read of old content.
     *
     * @return array<int, Closure(array<string, mixed>): array<string, mixed>>
     */
    public function migrations(): array
    {
        return [];
    }

    /** The blocks it may contain, or null when it holds no other blocks. */
    public function children(): ?ChildBlocks
    {
        return null;
    }

    /**
     * The container types it may be placed in, or null for anywhere (including the top level).
     * A column, for example, only exists inside columns.
     *
     * @return list<string>|null
     */
    public function parents(): ?array
    {
        return null;
    }

    /**
     * Checks that involve several fields or the children (the field checks have passed or
     * reported already). Add problems to $errors under $path (`$path.attrs.<field>` or
     * `$path.children`).
     *
     * @param  array<string, mixed>  $attrs  checked attributes, defaults filled in
     * @param  list<array<string, mixed>>  $children  checked children
     */
    public function validate(array $attrs, array $children, string $path, BlockErrors $errors): void {}

    /**
     * How many blocks this one stands for in the limit on a document's size
     * ({@see BlockValidator::MAX_BLOCKS}): more than one when it shows blocks kept elsewhere.
     *
     * @param  array<string, mixed>  $attrs  checked attributes, defaults filled in
     */
    public function weight(array $attrs): int
    {
        return 1;
    }

    /**
     * Changes checked attributes before they are stored (the HTML block sanitises its HTML).
     * Must give the same result when run again on its own output.
     *
     * @param  array<string, mixed>  $attrs
     * @return array<string, mixed>
     */
    public function prepare(array $attrs): array
    {
        return $attrs;
    }

    /**
     * The permission needed to add a block of this type or change one (null: none beyond
     * editing the entry). A block that is saved back unchanged, moved or removed needs none, so
     * an editor without it can still work on the rest of the page. Changes are logged.
     */
    public function permission(): ?string
    {
        return null;
    }

    /**
     * The default view. Themes override it with `views/blocks/<name>.blade.php` (a slash in the
     * name becomes a folder), whatever this returns.
     */
    public function view(): string
    {
        return 'theme::blocks.'.str_replace('/', '.', $this->name());
    }

    /**
     * Extra variables for the view, besides `$block`.
     *
     * @return array<string, mixed>
     */
    public function viewData(BlockView $block): array
    {
        return [];
    }

    /**
     * True when the block shows other content (such as the latest entries), so its HTML changes
     * without the entry being saved: the page holding it is not kept in the rendered-HTML cache,
     * and the guest page cache drops it when published content changes. Inside a reusable block
     * too.
     */
    public function isDynamic(): bool
    {
        return false;
    }

    /** True when there is nothing to show (such as a heading without text): nothing is rendered. */
    public function isEmpty(BlockView $block): bool
    {
        return false;
    }

    /**
     * @return list<Field>
     */
    final public function fields(): array
    {
        return $this->fieldCache ??= Field::assertDistinct($this->defineFields(), sprintf('block "%s"', $this->name()));
    }

    final public function field(string $name): ?Field
    {
        foreach ($this->fields() as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }
}
