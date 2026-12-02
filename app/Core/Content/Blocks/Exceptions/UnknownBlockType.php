<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Exceptions;

use InvalidArgumentException;

/** A block type was asked for by a name nobody registered. */
final class UnknownBlockType extends InvalidArgumentException
{
    public static function named(string $name): self
    {
        return new self(sprintf('No block type "%s" is registered.', $name));
    }
}
