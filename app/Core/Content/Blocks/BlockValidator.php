<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * Checks a block document against the registered block types and returns it in its stored form
 * (ADR 0007). Run it after {@see BlockMigrator}: blocks must be at their current version.
 *
 * A block is `{ id, type, v, attrs, children? }`:
 * - `id`: 8 to 64 letters, digits, `-` or `_`, unique in the document;
 * - `type`: a registered block type, allowed where it is placed (the container's children rule
 *   and the type's own `parents()`);
 * - `v`: the type's current version (older versions are upgraded first);
 * - `attrs`: exactly the type's fields (missing ones get their defaults);
 * - `children`: only on container types, at most {@see MAX_DEPTH} levels deep.
 *
 * A block of an unregistered type (its module is switched off) is accepted only unchanged:
 * when the stored content has a block with the same id and exactly the same JSON. It is kept
 * as stored, so the content survives until the module comes back. The ids inside it count too:
 * no block may reuse one.
 *
 * Checking stops at {@see MAX_BLOCKS} blocks, wherever they are nested. A reusable block counts
 * with the blocks it shows, so a small document cannot stand for a huge page.
 */
final class BlockValidator
{
    public const MAX_BLOCKS = 2000;

    public const MAX_DEPTH = 4;

    public const ID_PATTERN = '/^[A-Za-z0-9_-]{8,64}$/';

    private const KEYS = ['id', 'type', 'v', 'attrs', 'children'];

    private int $count = 0;

    /** @var array<string, true> */
    private array $ids = [];

    /** @var array<string, array<mixed>> stored blocks of unregistered types, by id */
    private array $kept = [];

    public function __construct(private readonly BlockRegistry $registry) {}

    /**
     * @param  array<mixed>  $blocks  the submitted document, already upgraded
     * @param  array<mixed>  $stored  the document as it is stored now (for unregistered blocks)
     * @param  string  $path  error key prefix, the request field name
     */
    public function validate(array $blocks, array $stored = [], string $path = 'content'): ValidatedContent
    {
        $this->count = 0;
        $this->ids = [];
        $this->kept = [];
        $this->collectUnregistered($stored);

        $errors = new BlockErrors;
        if (! array_is_list($blocks)) {
            $errors->add($path, __('The content must be a list of blocks.'));

            return new ValidatedContent([], $errors->all());
        }

        $result = $this->list($blocks, $path, 1, null, $errors);
        if ($this->count > self::MAX_BLOCKS) {
            $errors->add($path, __('The content may not have more than :max blocks.', ['max' => self::MAX_BLOCKS]));
        }

        return new ValidatedContent($result, $errors->all());
    }

    /**
     * Checks the attributes of one block of a known type and returns them with defaults filled
     * in. Used by the renderer too, which skips a block whose stored attributes are not valid.
     *
     * @return array<string, mixed>
     */
    public function attributes(BlockType $type, mixed $attrs, string $path, BlockErrors $errors): array
    {
        return Field::normaliseObject($type->fields(), $attrs ?? [], $path, $errors);
    }

    /**
     * Whether a block of this type may be placed in the given container (null: the top level).
     */
    public static function fits(BlockType $type, ?BlockType $parent): bool
    {
        $parents = $type->parents();
        if ($parents !== null && ($parent === null || ! in_array($parent->name(), $parents, true))) {
            return false;
        }

        return $parent === null || ($parent->children()?->allows($type->name()) ?? false);
    }

    /**
     * @param  list<mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    private function list(array $blocks, string $path, int $depth, ?BlockType $parent, BlockErrors $errors): array
    {
        $result = [];
        foreach ($blocks as $index => $block) {
            if ($this->count > self::MAX_BLOCKS) {
                break;
            }
            $checked = $this->block($block, $path.'.'.$index, $depth, $parent, $errors);
            if ($checked !== null) {
                $result[] = $checked;
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function block(mixed $block, string $path, int $depth, ?BlockType $parent, BlockErrors $errors): ?array
    {
        $this->count++;

        // An empty array is a list too, so `[]` and `{}` are both refused here.
        if (! is_array($block) || array_is_list($block)) {
            $errors->add($path, __('Each block must be an object with an id, a type and attributes.'));

            return null;
        }

        $id = $block['id'] ?? null;
        if (! is_string($id) || preg_match(self::ID_PATTERN, $id) !== 1) {
            $errors->add($path.'.id', __('Each block needs an id of 8 to 64 letters, digits, dashes or underscores.'));
        } elseif (isset($this->ids[$id])) {
            $errors->add($path.'.id', __('Two blocks have the same id.'));
        } else {
            $this->ids[$id] = true;
        }

        $name = $block['type'] ?? null;
        $type = is_string($name) ? $this->registry->find($name) : null;
        if ($type === null) {
            return $this->unregistered($block, $id, $path, $errors);
        }

        foreach (array_keys($block) as $key) {
            if (! in_array($key, self::KEYS, true)) {
                $errors->add($path.'.'.$key, __('This field is not part of a block.'));
            }
        }

        if (! self::fits($type, $parent)) {
            $errors->add($path.'.type', __('This block cannot be placed here.'));
        }

        $version = $block['v'] ?? null;
        if ($version !== $type->version()) {
            $errors->add($path.'.v', is_int($version) && $version > $type->version()
                ? __('This block was saved by a newer version of the site. Update the site or remove the block.')
                : __('The block version is not valid.'));
        }

        $problems = $errors->count();
        $result = [
            'id' => $id,
            'type' => $type->name(),
            'v' => $type->version(),
            'attrs' => $this->attributes($type, $block['attrs'] ?? [], $path.'.attrs', $errors),
        ];
        if ($errors->count() === $problems) {
            $result['attrs'] = $type->prepare($result['attrs']);
            $this->count += max(1, $type->weight($result['attrs'])) - 1;
        }

        $children = $block['children'] ?? null;
        $childRule = $type->children();
        if ($childRule === null) {
            if ($children !== null && $children !== []) {
                $errors->add($path.'.children', __('This block cannot contain other blocks.'));
            }
            $type->validate($result['attrs'], [], $path, $errors);

            return $result;
        }

        $children ??= [];
        if (! is_array($children) || ! array_is_list($children)) {
            $errors->add($path.'.children', __('The inner blocks must be a list.'));
            $children = [];
        } elseif ($depth >= self::MAX_DEPTH && $children !== []) {
            $errors->add($path.'.children', __('Blocks may not be nested more than :max levels deep.', ['max' => self::MAX_DEPTH]));
            $children = [];
        } elseif ($childRule->max !== null && count($children) > $childRule->max) {
            $errors->add($path.'.children', __('This block may not hold more than :max blocks.', ['max' => $childRule->max]));
            $children = array_slice($children, 0, $childRule->max);
        }

        $result['children'] = $this->list($children, $path.'.children', $depth + 1, $type, $errors);
        $type->validate($result['attrs'], $result['children'], $path, $errors);

        return $result;
    }

    /**
     * @param  array<mixed>  $block
     * @return array<mixed>|null
     */
    private function unregistered(array $block, mixed $id, string $path, BlockErrors $errors): ?array
    {
        $stored = is_string($id) ? ($this->kept[$id] ?? null) : null;

        // Loose comparison: the same keys and values, in any key order.
        if ($stored !== null && $stored == $block) {
            $this->claimIds($stored['children'] ?? null, $path, $errors);

            return $stored;
        }

        $errors->add($path.'.type', __('This block type is not available.'));

        return null;
    }

    /**
     * Counts the blocks inside a kept block and takes their ids.
     */
    private function claimIds(mixed $children, string $path, BlockErrors $errors): void
    {
        foreach (is_array($children) ? $children : [] as $child) {
            if (! is_array($child)) {
                continue;
            }
            $this->count++;
            $id = $child['id'] ?? null;
            if (is_string($id)) {
                if (isset($this->ids[$id])) {
                    $errors->add($path.'.id', __('Two blocks have the same id.'));
                }
                $this->ids[$id] = true;
            }
            $this->claimIds($child['children'] ?? null, $path, $errors);
        }
    }

    /**
     * @param  array<mixed>  $blocks
     */
    private function collectUnregistered(array $blocks): void
    {
        foreach ($blocks as $block) {
            if (! is_array($block) || ! is_string($block['id'] ?? null)) {
                continue;
            }
            if (! is_string($block['type'] ?? null) || ! $this->registry->has($block['type'])) {
                $this->kept[$block['id']] = $block;

                continue;
            }
            if (is_array($block['children'] ?? null)) {
                $this->collectUnregistered($block['children']);
            }
        }
    }
}
