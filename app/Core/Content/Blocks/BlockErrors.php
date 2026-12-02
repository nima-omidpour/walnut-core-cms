<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * Validation messages keyed by path, in the form Laravel uses for request errors
 * (`content.2.attrs.url`), so the admin can show each one next to its field.
 */
final class BlockErrors
{
    /** @var array<string, list<string>> */
    private array $messages = [];

    public function add(string $path, string $message): void
    {
        $this->messages[$path][] = $message;
    }

    public function has(string $path): bool
    {
        return isset($this->messages[$path]);
    }

    public function isEmpty(): bool
    {
        return $this->messages === [];
    }

    /**
     * @return array<string, list<string>>
     */
    public function all(): array
    {
        return $this->messages;
    }
}
