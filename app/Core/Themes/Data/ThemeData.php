<?php

declare(strict_types=1);

namespace App\Core\Themes\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A theme folder on the server, as the appearance screen lists it. */
#[TypeScript]
final class ThemeData extends Data
{
    /**
     * @param  list<string>  $problems  why it cannot be used; empty when it can
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $version,
        public ?string $description,
        public ?string $parent,
        public bool $active,
        public array $problems,
    ) {}
}
