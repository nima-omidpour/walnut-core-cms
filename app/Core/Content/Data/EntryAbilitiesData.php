<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the signed-in user may do with this entry, so the admin shows only the actions that
 * will work. The server still checks every request (EntryPolicy).
 */
#[TypeScript]
final class EntryAbilitiesData extends Data
{
    public function __construct(
        public bool $update,
        public bool $publish,
        public bool $delete,
    ) {}

    public static function for(Entry $entry, ?User $viewer): self
    {
        if ($viewer === null) {
            return new self(update: false, publish: false, delete: false);
        }

        $gate = Gate::forUser($viewer);

        return new self(
            update: $gate->allows('update', $entry),
            publish: $gate->allows('publish', $entry),
            delete: $gate->allows('delete', $entry),
        );
    }
}
