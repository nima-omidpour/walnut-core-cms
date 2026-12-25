<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Events\MediaUploaded;
use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaFolder;
use App\Core\Media\Models\MediaLibrary;
use App\Core\Media\Support\ImageSanitizer;
use App\Core\Media\Support\MediaFileGuard;
use App\Core\Media\Support\StorageRoom;
use App\Core\Media\Support\UploadLimits;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adds a file to the media library (docs/07 "Uploads and media"), whether it came in one request
 * or was put together from chunks:
 *
 * 1. size within walnut.media.max_upload_mb, and room for it (StorageRoom);
 * 2. name and extension safe, and the content's MIME type matching the extension (MediaFileGuard);
 * 3. images re-encoded, which strips EXIF/GPS and breaks polyglots (ImageSanitizer);
 * 4. the media folder's no-execute .htaccess in place (ProtectMediaFolder);
 * 5. stored under a random ULID name; the original name is kept as data only.
 *
 * The file at $path is consumed: it is rewritten (images) and moved into the library.
 * WebP conversions are queued by the library (MediaLibrary::registerMediaConversions).
 */
final class UploadMedia
{
    public function __construct(
        private readonly MediaFileGuard $guard,
        private readonly ImageSanitizer $images,
        private readonly ProtectMediaFolder $protect,
        private readonly StorageRoom $room,
    ) {}

    /**
     * @param  array{folder_id?: int|null, alt?: string|null, caption?: string|null}  $details
     */
    public function handle(User $uploader, string $path, string $originalName, array $details = [], string $field = 'file'): Media
    {
        $size = is_file($path) ? (int) filesize($path) : 0;
        if ($size > UploadLimits::maxFileBytes()) {
            throw ValidationException::withMessages([$field => __('The file is larger than :size MB.', [
                'size' => intdiv(UploadLimits::maxFileBytes(), 1024 * 1024),
            ])]);
        }

        $this->room->assertForMedia($uploader, $size, $field);

        ['extension' => $extension] = $this->guard->check($path, $originalName, $field);

        $dimensions = $this->images->handles($extension)
            ? $this->images->sanitize($path, $extension, $field)
            : null;

        $this->protect->handle();

        $baseName = $this->guard->baseName($originalName);
        $folderId = $this->folderId($details['folder_id'] ?? null);

        /** @var Media $media */
        $media = MediaLibrary::default()
            ->addMedia($path)
            ->usingName($this->displayName($baseName))
            ->usingFileName(Str::lower((string) Str::ulid()).'.'.$extension)
            ->withAttributes([
                'folder_id' => $folderId,
                'original_name' => $this->guard->shortName($originalName, field: $field),
                'alt' => $this->text($details['alt'] ?? null),
                'caption' => $this->text($details['caption'] ?? null),
                'width' => $dimensions['width'] ?? null,
                'height' => $dimensions['height'] ?? null,
                'uploaded_by' => $uploader->id,
            ])
            ->toMediaCollection(MediaLibrary::COLLECTION);

        MediaUploaded::dispatch($media);

        return $media;
    }

    /** The uploaded name without its extension, for display; "file" when nothing is left. */
    private function displayName(string $baseName): string
    {
        $name = trim(Str::contains($baseName, '.') ? Str::beforeLast($baseName, '.') : $baseName);

        return $name === '' ? 'file' : Str::limit($name, 190, '');
    }

    /** A folder that still exists, or the top level. */
    private function folderId(?int $folderId): ?int
    {
        return $folderId !== null && MediaFolder::query()->whereKey($folderId)->exists() ? $folderId : null;
    }

    private function text(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
