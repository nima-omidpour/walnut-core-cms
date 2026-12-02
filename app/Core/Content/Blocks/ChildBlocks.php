<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * Which blocks a container block (such as columns) may hold in its `children`.
 */
final readonly class ChildBlocks
{
    /**
     * @param  list<string>|null  $allowed  block names; null allows every registered block
     * @param  int|null  $max  the most children; null for no limit beyond the document's
     * @param  list<string>  $except  block names never allowed, even when $allowed is null
     */
    public function __construct(
        public ?array $allowed = null,
        public ?int $max = null,
        public array $except = [],
    ) {}

    public function allows(string $type): bool
    {
        return ! in_array($type, $this->except, true)
            && ($this->allowed === null || in_array($type, $this->allowed, true));
    }
}
