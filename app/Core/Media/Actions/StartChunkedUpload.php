<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\MediaFolder;
use App\Core\Media\Models\MediaUpload;
use App\Core\Media\Support\MediaFileGuard;
use App\Core\Media\Support\StorageRoom;
use App\Core\Media\Support\UploadLimits;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Opens a chunked upload (docs/07 "Chunked uploads"). The name is checked now, so a refused
 * file is not sent at all; the content is checked when the upload completes. The size the
 * client announces is a ceiling the chunks may never pass, and it is checked again at the end.
 * Each user may have walnut.media.max_open_uploads open at once.
 */
final class StartChunkedUpload
{
    public function __construct(
        private readonly MediaFileGuard $guard,
        private readonly StorageRoom $room,
    ) {}

    public function handle(User $user, string $name, int $size, ?int $folderId): MediaUpload
    {
        $this->guard->checkName($name, 'name');

        if ($size < 1 || $size > UploadLimits::maxFileBytes()) {
            throw ValidationException::withMessages(['size' => __('The file is larger than :size MB.', [
                'size' => intdiv(UploadLimits::maxFileBytes(), 1024 * 1024),
            ])]);
        }

        $open = MediaUpload::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHours(MediaUpload::ttlHours()))
            ->count();
        if ($open >= max(1, (int) config('walnut.media.max_open_uploads', 5))) {
            throw ValidationException::withMessages(['name' => __('Too many uploads are in progress. Wait for them to finish or cancel some.')]);
        }

        $this->room->assertForMedia($user, $size, 'size', countOpen: true);

        $upload = MediaUpload::query()->create([
            'user_id' => $user->id,
            'original_name' => $this->guard->baseName($name),
            'size' => $size,
            'chunk_size' => UploadLimits::chunkBytes(),
            'folder_id' => $folderId !== null && MediaFolder::query()->whereKey($folderId)->exists() ? $folderId : null,
        ]);

        // On the private disk (storage/app/private), never under public/.
        Storage::disk('local')->put($upload->partPath(), '');

        return $upload->refresh();
    }
}
