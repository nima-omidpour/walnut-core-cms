<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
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

    /** Block ids named in the record of a refused request. */
    private const MAX_LISTED = 20;

    /**
     * @param  list<array{id: string, type: string, before: array<mixed>|null, after: array<mixed>|null}>  $changes
     */
    public static function restrictedChanges(Entry|ReusableBlock|PageTemplate $subject, ?User $actor, array $changes): void
    {
        foreach ($changes as $change) {
            $logger = activity(self::LOG_NAME)
                ->event(self::RESTRICTED_BLOCK_CHANGED)
                ->performedOn($subject)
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
     * One row for the whole refused request, however many blocks it had, so repeating it cannot
     * bury the rest of the log.
     *
     * @param  Entry|ReusableBlock|PageTemplate|null  $subject  null when it was being created
     * @param  list<array{id: string, type: string, path: string}>  $blocks
     */
    public static function restrictedDenied(Entry|ReusableBlock|PageTemplate|null $subject, User $actor, array $blocks): void
    {
        if ($blocks === []) {
            return;
        }

        $listed = array_slice($blocks, 0, self::MAX_LISTED);
        $properties = ['block_id' => $blocks[0]['id'], 'block_type' => $blocks[0]['type']];
        if (count($blocks) > 1) {
            $properties['count'] = count($blocks);
            $properties['block_ids'] = array_column($listed, 'id');
        }

        $logger = activity(self::LOG_NAME)
            ->event(self::RESTRICTED_BLOCK_DENIED)
            ->causedBy($actor)
            ->withProperties($properties);
        if ($subject !== null) {
            $logger->performedOn($subject);
        }
        $logger->log(self::RESTRICTED_BLOCK_DENIED);

        Log::warning('A user without permission tried to add or change restricted blocks.', [
            'user_id' => $actor->id,
            'subject' => $subject === null ? null : class_basename($subject).'#'.$subject->id,
            'count' => count($blocks),
            'blocks' => array_map(fn (array $block): string => $block['type'].'#'.$block['id'], $listed),
        ]);
    }
}
