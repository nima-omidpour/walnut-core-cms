<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The author shown with an entry: just enough to display and filter by. */
#[TypeScript]
final class EntryAuthorData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(id: (int) $user->id, name: $user->name);
    }
}
