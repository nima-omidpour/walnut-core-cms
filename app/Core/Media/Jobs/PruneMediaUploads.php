<?php

declare(strict_types=1);

namespace App\Core\Media\Jobs;

use App\Core\Media\Actions\CancelChunkedUpload;
use App\Core\Media\Models\MediaUpload;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes chunked uploads left unfinished for walnut.media.upload_ttl_hours, and part files
 * without an upload row (their user was deleted), so abandoned chunks never fill the disk
 * (docs/07). Runs hourly from the scheduler.
 */
final class PruneMediaUploads
{
    public function handle(CancelChunkedUpload $cancel): void
    {
        $cutoff = now()->subHours(MediaUpload::ttlHours());

        MediaUpload::query()
            ->where('created_at', '<', $cutoff)
            ->lazyById()
            ->each(fn (MediaUpload $upload) => $cancel->handle($upload));

        $disk = Storage::disk('local');
        foreach ($disk->files(MediaUpload::DIRECTORY) as $file) {
            $id = basename($file, '.part');
            if ($disk->lastModified($file) < $cutoff->getTimestamp() && ! MediaUpload::query()->whereKey($id)->exists()) {
                $disk->delete($file);
            }
        }
    }
}
