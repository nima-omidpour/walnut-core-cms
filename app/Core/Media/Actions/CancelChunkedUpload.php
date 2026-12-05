<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\MediaUpload;
use Illuminate\Support\Facades\Storage;

/** Drops a chunked upload and the bytes received so far. */
final class CancelChunkedUpload
{
    public function handle(MediaUpload $upload): void
    {
        Storage::disk('local')->delete($upload->partPath());
        $upload->delete();
    }
}
