<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * What {@see BlockValidator} returns: the document in its stored form, and the problems found,
 * keyed by path (`content.0.attrs.level`). Store the blocks only when there are no errors.
 */
final readonly class ValidatedContent
{
    /**
     * @param  list<array<mixed>>  $blocks
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        public array $blocks,
        public array $errors,
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
