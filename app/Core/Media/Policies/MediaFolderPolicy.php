<?php

declare(strict_types=1);

namespace App\Core\Media\Policies;

use App\Core\Media\Models\MediaFolder;
use App\Models\User;

/** Folders: anyone who can browse the library sees them; media.folders changes them. */
final class MediaFolderPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('media.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('media.folders');
    }

    public function update(User $actor, MediaFolder $folder): bool
    {
        return $actor->checkPermissionTo('media.folders');
    }

    public function delete(User $actor, MediaFolder $folder): bool
    {
        return $actor->checkPermissionTo('media.folders');
    }
}
