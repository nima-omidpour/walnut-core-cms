<?php

declare(strict_types=1);

namespace App\Core\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One user's autosaved, unpublished edits of a published or scheduled entry (task 1.8). The
 * live entry is untouched until the user saves; the preview shows the copy. Saving the entry
 * deletes the saver's copy.
 *
 * @property int $id
 * @property int $entry_id
 * @property int $user_id
 * @property string $title
 * @property string|null $slug
 * @property string|null $excerpt
 * @property list<mixed>|null $content
 * @property array<string, mixed>|null $fields
 * @property list<int>|null $terms
 * @property array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}|null $seo search engine fields being edited (task 1.16)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['entry_id', 'user_id', 'title', 'slug', 'excerpt', 'content', 'fields', 'terms', 'seo'])]
final class EntryAutosave extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'fields' => 'array',
            'terms' => 'array',
            'seo' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Entry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function findFor(Entry $entry, User $user): ?self
    {
        return self::query()->where('entry_id', $entry->id)->where('user_id', $user->id)->first();
    }
}
