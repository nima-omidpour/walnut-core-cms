<?php

declare(strict_types=1);

namespace App\Core\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One saved version of an entry (task 3.1): the state right after a save. Written by
 * RecordRevision, never edited.
 *
 * @property int $id
 * @property int $entry_id
 * @property int|null $user_id who saved it; null once that user is deleted
 * @property array{title?: string, slug?: string|null, excerpt?: string|null, content?: list<mixed>|null, fields?: array<string, mixed>|null, template?: string|null, terms?: list<int>, seo?: array<string, mixed>} $snapshot
 * @property Carbon|null $created_at
 */
#[Fillable(['entry_id', 'user_id', 'snapshot', 'created_at'])]
final class Revision extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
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
}
