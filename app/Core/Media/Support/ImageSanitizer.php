<?php

declare(strict_types=1);

namespace App\Core\Media\Support;

use Illuminate\Validation\ValidationException;
use Intervention\Image\Encoders\AvifEncoder;
use Intervention\Image\Encoders\GifEncoder;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncoderInterface;
use Throwable;

/**
 * Re-encodes every uploaded image (docs/07). Decoding and encoding again keeps only the
 * pixels: EXIF data (GPS location included) and anything appended or hidden in the file, such
 * as PHP in a "polyglot" JPEG, is gone. The size is read from the header first, and images over
 * walnut.media.max_pixels are refused before decoding, so a decompression bomb cannot use up
 * the host's memory. For animated GIFs the limit covers all frames together.
 *
 * Without GD or Imagick nothing can be checked, so image uploads are refused (fail closed).
 */
final class ImageSanitizer
{
    /** Extensions that are re-encoded. */
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    public function handles(string $extension): bool
    {
        return in_array($extension, self::EXTENSIONS, true);
    }

    /**
     * Replaces the file at $path with a clean copy in the same format.
     *
     * @return array{width: int, height: int} the size after re-encoding (EXIF rotation applied)
     */
    public function sanitize(string $path, string $extension, string $field = 'file'): array
    {
        $info = @getimagesize($path);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            $this->fail($field, __('The image could not be read.'));
        }

        $frames = $extension === 'gif' ? $this->gifFrames($path) : 1;
        $maxPixels = (int) config('walnut.media.max_pixels', 40_000_000);
        if ($maxPixels < $info[0] * $info[1] * $frames) {
            $this->fail($field, __('The image is too large: at most :count megapixels.', [
                'count' => intdiv($maxPixels, 1_000_000),
            ]));
        }

        $manager = $this->manager();
        if ($manager === null) {
            $this->fail($field, __('This server cannot process images. Ask the host to enable the GD or Imagick PHP extension.'));
        }

        try {
            $image = $manager->read($path);
            $encoded = $image->encode($this->encoder($extension));
            $width = $image->width();
            $height = $image->height();
        } catch (Throwable) {
            // Corrupt data, or a format this host's GD build cannot decode (often AVIF).
            $this->fail($field, __('The image could not be read.'));
        }

        if (file_put_contents($path, $encoded->toString()) === false) {
            $this->fail($field, __('The image could not be saved.'));
        }

        return ['width' => $width, 'height' => $height];
    }

    /** Imagick when chosen and loaded, otherwise GD, otherwise nothing. */
    private function manager(): ?ImageManager
    {
        $options = ['autoOrientation' => true, 'decodeAnimation' => true, 'strip' => true];

        if (config('media-library.image_driver') === 'imagick' && extension_loaded('imagick')) {
            return ImageManager::imagick(...$options);
        }
        if (extension_loaded('gd')) {
            return ImageManager::gd(...$options);
        }

        return null;
    }

    private function encoder(string $extension): EncoderInterface
    {
        return match ($extension) {
            'jpg', 'jpeg' => new JpegEncoder(quality: 85, progressive: true, strip: true),
            'png' => new PngEncoder,
            'gif' => new GifEncoder,
            'webp' => new WebpEncoder(quality: 85, strip: true),
            'avif' => new AvifEncoder(quality: 70, strip: true),
            default => throw new \InvalidArgumentException("Not an image extension: {$extension}"),
        };
    }

    /**
     * Frames in a GIF, counted by their graphic control extensions (0x21 0xF9 0x04) without
     * decoding anything. At least 1.
     */
    private function gifFrames(string $path): int
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return 1;
        }

        $count = 0;
        $tail = '';
        while (! feof($handle)) {
            $block = fread($handle, 1024 * 1024);
            if ($block === false) {
                break;
            }
            // Carry the last two bytes over, so a marker split across blocks is still found;
            // two bytes cannot hold a whole marker, so none is counted twice.
            $data = $tail.$block;
            $count += substr_count($data, "\x21\xF9\x04");
            $tail = substr($data, -2);
        }
        fclose($handle);

        return max(1, $count);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
