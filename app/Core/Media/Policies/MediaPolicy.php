<?php

declare(strict_types=1);

namespace App\Core\Media\Policies;

use App\Core\Media\Models\Media;
use App\Models\User;

/**
 * Who may do what in the media library. Like entries, an Author changes only their own files.
 *
 * - media.view: browse and read files and folders (also what the editor's picker needs).
 * - media.upload: upload files (MediaUploadPolicy covers chunked uploads).
 * - media.update: edit one's own files (name, alt text, caption, folder); media.update_any: anyone's.
 * - media.delete: delete one's own files; media.delete_any: anyone's.
 * - media.folders: create, rename, move and delete folders (MediaFolderPolicy).
 */
final class MediaPolicy
{
    public const PERMISSIONS = [
        'media.view',
        'media.upload',
        'media.update',
        'media.update_any',
        'media.delete',
        'media.delete_any',
        'media.folders',
    ];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('media.view');
    }

    public function view(User $actor, Media $media): bool
    {
        return $actor->checkPermissionTo('media.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('media.upload');
    }

    public function update(User $actor, Media $media): bool
    {
        return $actor->checkPermissionTo('media.update_any')
            || ($actor->checkPermissionTo('media.update') && $this->owns($actor, $media));
    }

    public function delete(User $actor, Media $media): bool
    {
        return $actor->checkPermissionTo('media.delete_any')
            || ($actor->checkPermissionTo('media.delete') && $this->owns($actor, $media));
    }

    private function owns(User $actor, Media $media): bool
    {
        return $media->uploaded_by !== null && $media->uploaded_by === $actor->id;
    }
}
