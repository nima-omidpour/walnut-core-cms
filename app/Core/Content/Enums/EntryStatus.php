<?php

declare(strict_types=1);

namespace App\Core\Content\Enums;

/**
 * Where an entry is in its life. Trash is not a status: trashed entries are soft deleted and
 * keep the status they had, so restoring puts them back exactly as they were.
 */
enum EntryStatus: string
{
    /** Being written; only people who may edit it see it. */
    case Draft = 'draft';

    /** Submitted by an author and waiting for an editor to review and publish. */
    case Pending = 'pending';

    /** Will be published automatically at published_at (task 1.3). */
    case Scheduled = 'scheduled';

    /** Public once published_at has passed. */
    case Published = 'published';
}
