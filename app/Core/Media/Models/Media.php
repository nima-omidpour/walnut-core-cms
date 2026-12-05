<?php

declare(strict_types=1);

namespace App\Core\Media\Models;

use App\Core\Media\Enums\MediaKind;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * A file in the media library (ADR 0008): the package's media row plus folder, alt text,
 * caption, image size and who uploaded it. Files on disk have random names; the name the
 * user uploaded is kept in `original_name` and `name` only (docs/03).
 *
 * @property int $id
 * @property string $name display name, from the uploaded file name without its extension
 * @property string $file_name random name on disk
 * @property string|null $mime_type detected from the content, never sent by the client
 * @property int $size bytes
 * @property int|null $folder_id
 * @property string $original_name
 * @property string|null $alt
 * @property string|null $caption
 * @property int|null $width
 * @property int|null $height
 * @property int|null $uploaded_by
 * @property-read MediaFolder|null $folder
 * @property-read User|null $uploader
 */
final class Media extends BaseMedia
{
    /** Conversions (MediaLibrary::registerMediaConversions); all WebP, never upscaled. */
    public const THUMB = 'thumb';

    public const MEDIUM = 'md';

    public const LARGE = 'lg';

    /** Longest side of each conversion, in pixels. */
    public const SIZES = [self::THUMB => 400, self::MEDIUM => 960, self::LARGE => 1920];

    // The package's parent model leaves everything open ($guarded = []); the library lists
    // what may be filled. UploadMedia sets these through FileAdder::withAttributes().
    protected $guarded = ['id'];

    protected $fillable = [
        'folder_id',
        'original_name',
        'alt',
        'caption',
        'width',
        'height',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'folder_id' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'uploaded_by' => 'integer',
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<MediaFolder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function kind(): MediaKind
    {
        return MediaKind::fromMime($this->mime_type);
    }

    public function isImage(): bool
    {
        return $this->kind() === MediaKind::Image;
    }

    /** A conversion's URL once its queued job has made it, otherwise null. */
    public function conversionUrl(string $conversion): ?string
    {
        return $this->isImage() && $this->hasGeneratedConversion($conversion)
            ? $this->getUrl($conversion)
            : null;
    }

    /**
     * The width and height of a conversion, worked out from the original's size (they are
     * scaled to fit SIZES without upscaling), or null when the size is unknown.
     *
     * @return array{int, int}|null
     */
    public function conversionSize(string $conversion): ?array
    {
        $box = self::SIZES[$conversion] ?? null;
        if ($box === null || $this->width === null || $this->height === null || $this->width < 1 || $this->height < 1) {
            return null;
        }

        $scale = min(1, $box / max($this->width, $this->height));

        return [max(1, (int) round($this->width * $scale)), max(1, (int) round($this->height * $scale))];
    }
}
