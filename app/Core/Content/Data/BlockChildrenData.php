<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\ChildBlocks;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The blocks a container block may hold: `allowed` names (null: any block) except those in
 * `except`, and at most `max`.
 */
#[TypeScript]
final class BlockChildrenData extends Data
{
    /**
     * @param  list<string>|null  $allowed
     * @param  list<string>  $except
     */
    public function __construct(
        public ?array $allowed,
        public array $except,
        public ?int $max,
    ) {}

    public static function fromRule(ChildBlocks $rule): self
    {
        return new self(allowed: $rule->allowed, except: $rule->except, max: $rule->max);
    }
}
