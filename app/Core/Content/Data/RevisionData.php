<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\Revision;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One line of an entry's revision list (task 3.1): when, by whom, and the title it had. */
#[TypeScript]
final class RevisionData extends Data
{
    public function __construct(
        public int $id,
        public string $title,
        /** Who saved it; null when that user has been deleted. */
        public ?EntryAuthorData $author,
        public ?string $created_at,
    ) {}

    /**
     * Needs `user` loaded, so a list does not query per revision.
     */
    public static function fromModel(Revision $revision): self
    {
        $user = $revision->user;

        return new self(
            id: (int) $revision->id,
            title: (string) ($revision->snapshot['title'] ?? ''),
            author: $user === null ? null : EntryAuthorData::fromModel($user),
            created_at: $revision->created_at?->toIso8601String(),
        );
    }
}
