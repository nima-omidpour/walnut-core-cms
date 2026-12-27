<?php

declare(strict_types=1);

namespace App\Core\Translation\Models;

use App\Core\Content\Models\Entry;
use App\Core\Translation\Enums\TranslationError;
use App\Core\Translation\Enums\TranslationStatus;
use App\Core\Translation\Support\EntryDocument;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * How a translation stands against the main language (ADR 0021): the main-language texts it was
 * last matched with, whether they changed since, and the automatic translation going on.
 *
 * @phpstan-import-type Document from EntryDocument
 *
 * @property int $id
 * @property int $entry_id
 * @property Document $snapshot
 * @property bool $outdated
 * @property Carbon|null $translated_at
 * @property TranslationStatus|null $status
 * @property TranslationError|null $error
 * @property Carbon|null $status_at
 * @property string|null $run
 * @property int|null $requested_by
 * @property array{snapshot: Document, texts: list<string>}|null $pending
 */
#[Fillable(['entry_id', 'snapshot', 'outdated', 'translated_at', 'status', 'error', 'status_at', 'run', 'requested_by', 'pending'])]
final class TranslationState extends Model
{
    /** A run that said nothing for this long is taken as lost, and may be started again. */
    public const LOST_AFTER_MINUTES = 15;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_id' => 'integer',
            'requested_by' => 'integer',
            'snapshot' => 'array',
            'pending' => 'array',
            'outdated' => 'boolean',
            'status' => TranslationStatus::class,
            'error' => TranslationError::class,
            'translated_at' => 'datetime',
            'status_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Entry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class)->withTrashed();
    }

    /** The translation's state; a translation without one starts as matched with the source now. */
    public static function for(Entry $translation, Entry $source): self
    {
        return self::query()->firstOrCreate(
            ['entry_id' => $translation->id],
            ['snapshot' => EntryDocument::of($source), 'outdated' => false],
        );
    }

    /** Waiting in the queue or being translated right now. */
    public function isBusy(): bool
    {
        return in_array($this->status, [TranslationStatus::Queued, TranslationStatus::Running], true)
            && $this->status_at !== null
            && $this->status_at->greaterThan(now()->subMinutes(self::LOST_AFTER_MINUTES));
    }

    public function moveTo(?TranslationStatus $status, ?TranslationError $error = null): void
    {
        $this->forceFill(['status' => $status, 'error' => $error, 'status_at' => now()])->save();
    }

    /**
     * The translation now says what the given main-language texts say.
     *
     * @param  Document  $snapshot
     */
    public function matched(array $snapshot): void
    {
        $this->forceFill([
            'snapshot' => $snapshot,
            'outdated' => false,
            'translated_at' => now(),
            'status' => null,
            'error' => null,
            'status_at' => now(),
            'pending' => null,
        ])->save();
    }
}
