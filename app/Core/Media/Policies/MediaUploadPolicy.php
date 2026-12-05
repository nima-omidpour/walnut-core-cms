<?php

declare(strict_types=1);

namespace App\Core\Media\Policies;

use App\Core\Media\Models\MediaUpload;
use App\Models\User;

/** Chunked uploads: started with media.upload, and only ever touched by the user who started them. */
final class MediaUploadPolicy
{
    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('media.upload');
    }

    public function update(User $actor, MediaUpload $upload): bool
    {
        return $actor->checkPermissionTo('media.upload') && $upload->user_id === $actor->id;
    }

    public function delete(User $actor, MediaUpload $upload): bool
    {
        return $this->update($actor, $upload);
    }
}
