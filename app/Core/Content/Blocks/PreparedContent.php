<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * Blocks ready to store, and the changes to restricted blocks (such as HTML) that the save makes,
 * for the activity log.
 */
final readonly class PreparedContent
{
    /**
     * @param  list<array<mixed>>  $blocks
     * @param  list<array{id: string, type: string, before: array<mixed>|null, after: array<mixed>|null}>  $restrictedChanges
     *                                                                                                                         attributes before and after; null when added or removed
     */
    public function __construct(
        public array $blocks,
        public array $restrictedChanges = [],
    ) {}
}
