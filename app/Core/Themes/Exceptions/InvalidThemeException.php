<?php

declare(strict_types=1);

namespace App\Core\Themes\Exceptions;

use RuntimeException;

/**
 * A theme is missing, has an invalid theme.json, or cannot be used (incompatible core version,
 * unusable parent). The theme loader catches it and falls back; it never reaches a visitor.
 */
final class InvalidThemeException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public readonly string $theme,
        public readonly string $path,
        public readonly array $errors,
    ) {
        parent::__construct(sprintf('Theme "%s" cannot be used (%s): %s.', $theme, $path, implode('; ', $errors)));
    }
}
