<?php

declare(strict_types=1);

namespace App\Core\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * The owner of every file in the media library (ADR 0008). spatie/laravel-medialibrary attaches
 * media to a model; the library is that model, so files never disappear with a user or entry.
 * There is one library, `default`, created by the migration.
 *
 * @property int $id
 * @property string $key
 */
final class MediaLibrary extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const DEFAULT = 'default';

    public const COLLECTION = 'library';

    protected $fillable = ['key'];

    public static function default(): self
    {
        return self::query()->firstOrCreate(['key' => self::DEFAULT]);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION)->useDisk((string) config('walnut.media.disk'));
    }

    /**
     * WebP copies for the site's srcset and the admin grid, made by a queued job (database
     * queue by default, so they work on shared hosting). Fit::Max never upscales.
     */
    public function registerMediaConversions(?BaseMedia $media = null): void
    {
        foreach (Media::SIZES as $name => $box) {
            $this->addMediaConversion($name)
                ->queued()
                ->fit(Fit::Max, $box, $box)
                ->format('webp')
                ->quality(82);
        }
    }
}
