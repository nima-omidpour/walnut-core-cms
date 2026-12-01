<?php

declare(strict_types=1);

namespace App\Core\Hooks\Events;

/**
 * Dispatched through Laravel's event dispatcher after every hook action has run its listeners.
 */
final readonly class ActionDispatched
{
    /**
     * @param  list<mixed>  $arguments
     */
    public function __construct(
        public string $hook,
        public array $arguments,
    ) {}
}
