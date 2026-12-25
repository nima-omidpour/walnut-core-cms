<?php

declare(strict_types=1);

namespace App\Core\Media\Support;

/**
 * How many pixels a decoder would make of an image file, read from the file's own structure
 * without decoding anything (docs/07 "Uploads and media").
 *
 * PHP's getimagesize() is not enough for this: it reads some JPEG markers differently from the
 * library that decodes the image, so a crafted file can show it a small size and the decoder a
 * huge one, and it says nothing about the frames of an animation. Here each format is read
 * strictly, and a file that is not built exactly as its format says is refused (null).
 */
final class ImageSize
{
    /** More frames than this are refused, however small they are. */
    public const MAX_FRAMES = 1000;

    /**
     * Pixels of all frames together, or null when the file is not a well-formed image of this
     * kind, is an animation nothing here can count, or has too many frames.
     *
     * @param  int  $canvas  width x height as getimagesize() reads them
     */
    public static function pixels(string $path, string $extension, int $canvas): ?int
    {
        $file = @fopen($path, 'rb');
        if ($file === false) {
            return null;
        }

        try {
            $pixels = match ($extension) {
                'jpg', 'jpeg' => self::jpeg($file),
                'gif' => self::gif($file),
                'webp' => self::webp($file, $canvas),
                'avif' => self::avif($file, $canvas),
                default => $canvas,
            };
        } finally {
            fclose($file);
        }

        return $pixels === null ? null : max($pixels, $canvas);
    }

    /**
     * Walks the segments up to the image data. Between two segments only 0xFF fill bytes may
     * stand, markers without a length (TEM, RSTn, a stuffed 0xFF00) are refused, and there must be
     * exactly one frame header.
     *
     * @param  resource  $file
     */
    private static function jpeg($file): ?int
    {
        if (fread($file, 2) !== "\xFF\xD8") {
            return null;
        }

        $pixels = null;
        while (true) {
            if (self::byte($file) !== 0xFF) {
                return null;
            }
            do {
                $marker = self::byte($file);
            } while ($marker === 0xFF);

            // Start of scan: the header is over.
            if ($marker === 0xDA) {
                return $pixels;
            }
            if ($marker === null || $marker <= 0x01 || ($marker >= 0xD0 && $marker <= 0xD9)) {
                return null;
            }

            $length = self::number($file, 2, 'n');
            if ($length === null || $length < 2) {
                return null;
            }
            $length -= 2;

            // SOF0 to SOF15, without DHT (C4), JPG (C8) and DAC (CC).
            if ($marker >= 0xC0 && $marker <= 0xCF && ! in_array($marker, [0xC4, 0xC8, 0xCC], true)) {
                $frame = $length >= 5 ? self::read($file, 5) : null;
                if ($pixels !== null || $frame === null) {
                    return null;
                }
                /** @var array{height: int, width: int} $size */
                $size = unpack('x/nheight/nwidth', $frame);
                $pixels = $size['height'] * $size['width'];
                $length -= 5;
            }

            if (! self::skip($file, $length)) {
                return null;
            }
        }
    }

    /**
     * Counts every image in the file, with or without the optional extension in front of it. Each
     * is as large as the whole screen when decoded, or larger when its own size says so.
     *
     * @param  resource  $file
     */
    private static function gif($file): ?int
    {
        $header = self::read($file, 13);
        if ($header === null || ! in_array(substr($header, 0, 6), ['GIF87a', 'GIF89a'], true)) {
            return null;
        }
        /** @var array{width: int, height: int, flags: int} $screen */
        $screen = unpack('vwidth/vheight/Cflags', $header, 6);
        if (! self::skipColors($file, $screen['flags'])) {
            return null;
        }

        $pixels = 0;
        $frames = 0;
        while (true) {
            $block = self::byte($file);

            if ($block === 0x3B) {
                return $frames > 0 ? $pixels : null;
            }
            if ($block === 0x21) {
                if (self::byte($file) === null || ! self::skipSubBlocks($file)) {
                    return null;
                }

                continue;
            }

            $descriptor = $block === 0x2C ? self::read($file, 9) : null;
            if ($descriptor === null || ++$frames > self::MAX_FRAMES) {
                return null;
            }
            /** @var array{left: int, top: int, width: int, height: int, flags: int} $image */
            $image = unpack('vleft/vtop/vwidth/vheight/Cflags', $descriptor);
            $pixels += max($screen['width'], $image['left'] + $image['width'])
                * max($screen['height'], $image['top'] + $image['height']);

            // The colour table, the LZW code size, then the data.
            if (! self::skipColors($file, $image['flags']) || self::byte($file) === null || ! self::skipSubBlocks($file)) {
                return null;
            }
        }
    }

    /**
     * Counts the frames (ANMF chunks). Every one is drawn on the whole canvas.
     *
     * @param  resource  $file
     */
    private static function webp($file, int $canvas): ?int
    {
        $header = self::read($file, 12);
        if ($header === null || ! str_starts_with($header, 'RIFF') || ! str_ends_with($header, 'WEBP')) {
            return null;
        }

        $frames = 0;
        while (($name = self::read($file, 4)) !== null) {
            $length = self::number($file, 4, 'V');
            if ($length === null || ($name === 'ANMF' && ++$frames > self::MAX_FRAMES)) {
                return null;
            }
            // Chunks are padded to an even length; the last one's padding may be missing.
            if (! self::skip($file, $length)) {
                return null;
            }
            if ($length % 2 === 1) {
                fread($file, 1);
            }
        }

        return $canvas * max(1, $frames);
    }

    /**
     * A still image only: an image sequence (brand `avis`) is refused, since its frames cannot be
     * counted without reading the whole video structure.
     *
     * @param  resource  $file
     */
    private static function avif($file, int $canvas): ?int
    {
        $length = self::number($file, 4, 'N');
        if ($length === null || $length < 16 || $length > 4096 || self::read($file, 4) !== 'ftyp') {
            return null;
        }
        $brands = self::read($file, $length - 8);

        return $brands === null || in_array('avis', str_split($brands, 4), true) ? null : $canvas;
    }

    /**
     * @param  resource  $file
     *
     * @phpstan-impure
     */
    private static function skipColors($file, int $flags): bool
    {
        return ($flags & 0x80) === 0 || self::skip($file, 3 * (2 << ($flags & 0x07)));
    }

    /**
     * @param  resource  $file
     *
     * @phpstan-impure
     */
    private static function skipSubBlocks($file): bool
    {
        while (($length = self::byte($file)) !== 0) {
            if ($length === null || ! self::skip($file, $length)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Moves on by this many bytes; false when the file ends before that.
     *
     * @param  resource  $file
     *
     * @phpstan-impure
     */
    private static function skip($file, int $length): bool
    {
        if ($length === 0) {
            return true;
        }

        // fseek() may go past the end, so the last byte is read to prove that it is there.
        return fseek($file, $length - 1, SEEK_CUR) === 0 && self::byte($file) !== null;
    }

    /**
     * @param  resource  $file
     *
     * @phpstan-impure
     */
    private static function byte($file): ?int
    {
        $byte = fgetc($file);

        return $byte === false ? null : ord($byte);
    }

    /**
     * @param  resource  $file
     * @param  'n'|'N'|'V'  $format
     *
     * @phpstan-impure
     */
    private static function number($file, int $length, string $format): ?int
    {
        $bytes = self::read($file, $length);
        $value = $bytes === null ? false : unpack($format, $bytes);

        return $value === false ? null : (int) $value[1];
    }

    /**
     * Exactly this many bytes, or null.
     *
     * @param  resource  $file
     *
     * @phpstan-impure
     */
    private static function read($file, int $length): ?string
    {
        $bytes = $length > 0 ? fread($file, $length) : false;

        return is_string($bytes) && strlen($bytes) === $length ? $bytes : null;
    }
}
