<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use LogicException;

/**
 * Brings stored blocks up to their type's current version (ADR 0007). Content is upgraded when
 * it is read (for the editor and for rendering) and saved in the new format the next time the
 * entry is saved, so a version change never needs a bulk database migration.
 *
 * Left as they are: blocks of a type that is not registered (a module may be switched off;
 * the JSON must survive until it comes back), blocks newer than the registered type, and
 * anything that is not a block. Validation decides what to do with those.
 */
final class BlockMigrator
{
    public function __construct(private readonly BlockRegistry $registry) {}

    /**
     * @param  array<mixed>  $blocks
     * @return array<mixed>
     */
    public function upgrade(array $blocks): array
    {
        return array_map(fn (mixed $block): mixed => $this->upgradeBlock($block), $blocks);
    }

    private function upgradeBlock(mixed $block): mixed
    {
        if (! is_array($block) || ! is_string($block['type'] ?? null)) {
            return $block;
        }

        // An unknown block is kept byte for byte, children included, so it can be saved back.
        $type = $this->registry->find($block['type']);
        if ($type === null) {
            return $block;
        }

        // A block saved before versions existed is version 1.
        $version = $block['v'] ?? 1;
        if (! is_int($version) || $version < 1 || $version > $type->version()) {
            return $block;
        }

        $migrations = $type->migrations();
        while ($version < $type->version()) {
            $block = $migrations[$version]($block);
            // @phpstan-ignore function.alreadyNarrowedType (a migration is user code)
            if (! is_array($block)) {
                throw new LogicException(sprintf('The "%s" block migration from version %d did not return a block.', $type->name(), $version));
            }
            $version++;
        }
        $block['v'] = $version;

        if (is_array($block['children'] ?? null)) {
            $block['children'] = $this->upgrade($block['children']);
        }

        return $block;
    }
}
