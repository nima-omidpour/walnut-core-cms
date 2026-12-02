<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Exceptions;

use LogicException;

/** Two block types tried to use the same name; the second is refused. */
final class DuplicateBlockType extends LogicException
{
    public static function named(string $name): self
    {
        return new self(sprintf('A block type named "%s" is already registered.', $name));
    }
}
