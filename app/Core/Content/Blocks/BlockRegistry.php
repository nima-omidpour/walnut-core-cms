<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use App\Core\Content\Blocks\Exceptions\DuplicateBlockType;
use App\Core\Content\Blocks\Exceptions\InvalidBlockType;
use App\Core\Content\Blocks\Exceptions\UnknownBlockType;
use Throwable;

/**
 * Every block type the site knows (ADR 0007). The core registers its blocks when the content
 * provider loads; a module registers its own in its service provider's boot():
 *
 *     $this->app->make(BlockRegistry::class)->register(new ProductGridBlock);
 *
 * A name can be registered once; the definition is checked when it is registered, so a broken
 * block type fails at boot instead of when a page is rendered.
 */
final class BlockRegistry
{
    public const NAME_PATTERN = '#^[a-z][a-z0-9]*(?:-[a-z0-9]+)*(?:/[a-z][a-z0-9]*(?:-[a-z0-9]+)*)?$#';

    /** @var array<string, BlockType> */
    private array $types = [];

    /**
     * @throws DuplicateBlockType when the name is taken
     * @throws InvalidBlockType when the definition is broken
     */
    public function register(BlockType $type): void
    {
        $name = $type->name();

        if (isset($this->types[$name])) {
            throw DuplicateBlockType::named($name);
        }

        $this->assertValid($type);

        $this->types[$name] = $type;
    }

    public function has(string $name): bool
    {
        return isset($this->types[$name]);
    }

    /**
     * @throws UnknownBlockType
     */
    public function get(string $name): BlockType
    {
        return $this->types[$name] ?? throw UnknownBlockType::named($name);
    }

    public function find(string $name): ?BlockType
    {
        return $this->types[$name] ?? null;
    }

    /**
     * @return list<BlockType> in the order they were registered
     */
    public function all(): array
    {
        return array_values($this->types);
    }

    private function assertValid(BlockType $type): void
    {
        $name = $type->name();

        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw InvalidBlockType::because($name, 'the name must be lower-case words joined by dashes, with an optional "module/" prefix');
        }

        $version = $type->version();
        if ($version < 1) {
            throw InvalidBlockType::because($name, 'the version must be 1 or higher');
        }

        // One migration from each older version, and nothing else.
        $migrations = $type->migrations();
        $expected = $version > 1 ? range(1, $version - 1) : [];
        $keys = array_keys($migrations);
        sort($keys);
        if ($keys !== $expected) {
            throw InvalidBlockType::because($name, sprintf(
                'version %d needs a migration from each of the versions [%s], it has [%s]',
                $version,
                implode(', ', $expected),
                implode(', ', $keys),
            ));
        }
        try {
            $type->fields();
        } catch (Throwable $e) {
            throw InvalidBlockType::because($name, $e->getMessage());
        }

        $children = $type->children();
        $names = [...($children->allowed ?? []), ...($children->except ?? []), ...($type->parents() ?? [])];
        foreach ($names as $other) {
            if (preg_match(self::NAME_PATTERN, $other) !== 1) {
                throw InvalidBlockType::because($name, sprintf('"%s" is not a block name', $other));
            }
        }
    }
}
