<?php

use App\Core\Media\Models\Media;
use Spatie\MediaLibrary\Conversions\ImageGenerators\Avif;
use Spatie\MediaLibrary\Conversions\ImageGenerators\Image;
use Spatie\MediaLibrary\Conversions\ImageGenerators\Webp;

/*
| spatie/laravel-medialibrary, as the media library uses it (ADR 0008). Only the keys set here
| differ from the package defaults; the rest come from the package's own config file.
| Uploads are checked and re-encoded by UploadMedia before they reach the library.
*/

return [

    'disk_name' => env('MEDIA_DISK', 'media'),

    // UploadMedia enforces the real limit (walnut.media.max_upload_mb) before this is reached.
    'max_file_size' => 1024 * 1024 * (int) env('MEDIA_MAX_UPLOAD_MB', 64),

    'queue_connection_name' => env('QUEUE_CONNECTION', 'database'),

    'queue_conversions_by_default' => true,

    'media_model' => Media::class,

    // No optimiser binaries: shared hosts do not have them and often disable exec().
    'image_optimizers' => [],

    // Images only: PDF and video thumbnails need Imagick/Ghostscript or ffmpeg.
    'image_generators' => [
        Image::class,
        Webp::class,
        Avif::class,
    ],

    // GD is on every shared host; set IMAGE_DRIVER=imagick where Imagick is available.
    'image_driver' => env('IMAGE_DRIVER', 'gd'),

    'responsive_images' => [
        'use_tiny_placeholders' => false,
    ],

];
