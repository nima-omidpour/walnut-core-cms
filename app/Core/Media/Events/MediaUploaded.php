<?php

declare(strict_types=1);

namespace App\Core\Media\Events;

use App\Core\Media\Models\Media;
use Illuminate\Foundation\Events\Dispatchable;

/** A file was added to the media library (docs/02). Its conversions are already queued. */
final class MediaUploaded
{
    use Dispatchable;

    public function __construct(public readonly Media $media) {}
}
