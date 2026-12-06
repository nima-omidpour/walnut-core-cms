<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Revision;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Writes changes to restricted blocks (raw HTML) and refused attempts to the activity log (log
 * name "content"), as docs/07 requires: every change with the before and after values.
 */
final class ContentActivity
{
    public const LOG_NAME = 'content';

    public const RESTRICTED_BLOCK_CHANGED = 'restricted_block_changed';

    public const RESTRICTED_BLOCK_DENIED = 'restricted_block_denied';

    public const REVISION_RESTORED = 'revision_restored';

    /**
     * @param  list<array{id: string, type: string, before: array<mixed>|null, after: array<mixed>|null}>  $changes
     */
    public static function restrictedChanges(Entry $entry, ?User $actor, array $changes): void
    {
        foreach ($changes as $change) {
            $logger = activity(self::LOG_NAME)
                ->event(self::RESTRICTED_BLOCK_CHANGED)
                ->performedOn($entry)
                ->withProperties([
                    'block_id' => $change['id'],
                    'block_type' => $change['type'],
                    'before' => $change['before'],
                    'after' => $change['after'],
                ]);
            if ($actor !== null) {
                $logger->causedBy($actor);
            }
            $logger->log(self::RESTRICTED_BLOCK_CHANGED);
        }
    }

    /** An earlier revision was put back on the entry (task 3.1). */
    public static function revisionRestored(Entry $entry, User $actor, Revision $revision): void
    {
        activity(self::LOG_NAME)
            ->event(self::REVISION_RESTORED)
            ->performedOn($entry)
            ->causedBy($actor)
            ->withProperties(['revision_id' => $revision->id, 'revision_saved_at' => $revision->created_at?->toIso8601String()])
            ->log(self::REVISION_RESTORED);
    }

    /**
     * @param  list<array{id: string, type: string, path: string}>  $blocks
     */
    public static function restrictedDenied(?Entry $entry, User $actor, array $blocks): void
    {
        foreach ($blocks as $block) {
            $logger = activity(self::LOG_NAME)
                ->event(self::RESTRICTED_BLOCK_DENIED)
                ->causedBy($actor)
                ->withProperties(['block_id' => $block['id'], 'block_type' => $block['type']]);
            if ($entry !== null) {
                $logger->performedOn($entry);
            }
            $logger->log(self::RESTRICTED_BLOCK_DENIED);
        }

        Log::warning('A user without permission tried to add or change restricted blocks.', [
            'user_id' => $actor->id,
            'entry_id' => $entry?->id,
            'blocks' => array_map(fn (array $block): string => $block['type'].'#'.$block['id'], $blocks),
        ]);
    }
}
