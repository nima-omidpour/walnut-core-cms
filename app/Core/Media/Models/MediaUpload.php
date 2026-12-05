<?php

declare(strict_types=1);

namespace App\Core\Media\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A chunked upload in progress (docs/07 "Chunked uploads"). Its bytes are appended to one file
 * on the private disk, never under public/. Uploads not finished within
 * walnut.media.upload_ttl_hours are deleted with their file by PruneMediaUploads (hourly).
 *
 * @property string $id ULID
 * @property int $user_id
 * @property string $original_name
 * @property int $size total bytes the client announced; checked against what arrives
 * @property int $received bytes stored so far
 * @property int $chunk_size
 * @property int|null $folder_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class MediaUpload extends Model
{
    use HasUlids;

    /** Private (`local`) disk folder holding the parts. */
    public const DIRECTORY = 'media-chunks';

    protected $fillable = ['user_id', 'original_name', 'size', 'chunk_size', 'folder_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'size' => 'integer',
            'received' => 'integer',
            'chunk_size' => 'integer',
            'folder_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Path of the part file on the `local` (private) disk. */
    public function partPath(): string
    {
        return self::DIRECTORY.'/'.$this->id.'.part';
    }

    public function absolutePartPath(): string
    {
        return Storage::disk('local')->path($this->partPath());
    }

    public function expiresAt(): Carbon
    {
        return $this->created_at->copy()->addHours(self::ttlHours());
    }

    public static function ttlHours(): int
    {
        return max(1, (int) config('walnut.media.upload_ttl_hours', 24));
    }
}
