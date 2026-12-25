<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\ReusableBlock;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Finds the blocks of reusable blocks while entries render and validate (task 3.3). A request
 * reads each one once. {@see version()} changes whenever any reusable block is saved or deleted,
 * and is part of the rendered-HTML fingerprint, so entries that use it render again.
 */
final class ReusableBlocks
{
    private const VERSION_KEY = 'walnut:reusable-blocks:version';

    /** @var array<int, list<array<string, mixed>>|null> */
    private array $memo = [];

    /** @var array<int, int> */
    private array $sizes = [];

    public function __construct(private readonly Cache $cache) {}

    /**
     * @return list<array<string, mixed>>|null null when there is no such reusable block
     */
    public function content(int $id): ?array
    {
        if (! array_key_exists($id, $this->memo)) {
            $this->memo[$id] = ReusableBlock::query()->whereKey($id)->value('content');
        }

        return $this->memo[$id];
    }

    public function exists(int $id): bool
    {
        return $this->content($id) !== null;
    }

    /** How many blocks it holds, nested ones included. */
    public function size(int $id): int
    {
        return $this->sizes[$id] ??= self::count($this->content($id) ?? []);
    }

    /**
     * @param  array<mixed>  $blocks
     */
    private static function count(array $blocks): int
    {
        $count = 0;
        foreach ($blocks as $block) {
            $count += 1 + (is_array($block) && is_array($block['children'] ?? null) ? self::count($block['children']) : 0);
        }

        return $count;
    }

    public function version(): string
    {
        $version = $this->cache->get(self::VERSION_KEY);

        return is_string($version) ? $version : '0';
    }

    /** Call after a reusable block is created, changed or deleted. */
    public function changed(): void
    {
        $this->memo = [];
        $this->sizes = [];
        $this->cache->forever(self::VERSION_KEY, (string) microtime(true));
    }
}
