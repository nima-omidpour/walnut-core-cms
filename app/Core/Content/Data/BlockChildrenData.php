<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\ChildBlocks;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The blocks a container block may hold: `allowed` names (null: any block) and at most `max`.
 */
#[TypeScript]
final class BlockChildrenData extends Data
{
    /**
     * @param  list<string>|null  $allowed
     */
    public function __construct(
        public ?array $allowed,
        public ?int $max,
    ) {}

    public static function fromRule(ChildBlocks $rule): self
    {
        return new self(allowed: $rule->allowed, max: $rule->max);
    }
}
