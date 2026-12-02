<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Exceptions;

use LogicException;

/** A block type's own definition is broken (bad name, version or migrations). */
final class InvalidBlockType extends LogicException
{
    public static function because(string $name, string $problem): self
    {
        return new self(sprintf('Block type "%s" is not valid: %s.', $name, $problem));
    }
}
