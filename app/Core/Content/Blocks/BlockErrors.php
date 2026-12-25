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

    private int $count = 0;

    public function add(string $path, string $message): void
    {
        $this->messages[$path][] = $message;
        $this->count++;
    }

    /** How many problems were added so far; the same number before and after a check means it passed. */
    public function count(): int
    {
        return $this->count;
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
