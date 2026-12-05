<?php

declare(strict_types=1);

namespace App\Core\Media\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What a media file is, from its detected MIME type; used for filters and icons. */
#[TypeScript]
enum MediaKind: string
{
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Document = 'document';

    public static function fromMime(?string $mime): self
    {
        return match (true) {
            $mime === null => self::Document,
            str_starts_with($mime, 'image/') => self::Image,
            str_starts_with($mime, 'video/') => self::Video,
            str_starts_with($mime, 'audio/') => self::Audio,
            default => self::Document,
        };
    }

    /** The SQL LIKE pattern of this kind's MIME types, or null for documents (everything else). */
    public function mimePrefix(): ?string
    {
        return match ($this) {
            self::Image => 'image/%',
            self::Video => 'video/%',
            self::Audio => 'audio/%',
            self::Document => null,
        };
    }
}
