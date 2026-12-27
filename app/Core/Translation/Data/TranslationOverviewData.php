<?php

declare(strict_types=1);

namespace App\Core\Translation\Data;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Translation\Enums\TranslationStatus;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\TranslationConfig;
use App\Core\Translation\Support\TranslationGroup;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The translations of an entry (ADR 0021): the same answer for each entry of the group. */
#[TypeScript]
final class TranslationOverviewData extends Data
{
    /**
     * @param  list<TranslationStateData>  $translations
     */
    public function __construct(
        /** Whether the translation service is set up and switched on. */
        public bool $automatic,
        /** The entry in the main language, which translations are made from; null when there is none. */
        public ?int $source_id,
        public array $translations,
    ) {}

    public static function for(Entry $entry): self
    {
        $source = TranslationGroup::source($entry);
        $translations = $source === null ? [] : TranslationGroup::translations($source);
        $states = TranslationState::query()
            ->whereIn('entry_id', array_map(fn (Entry $translation): int => (int) $translation->id, array_values($translations)))
            ->get()
            ->keyBy('entry_id');

        $list = [];
        foreach ($translations as $translation) {
            $state = $states->get($translation->id);
            $list[] = new TranslationStateData(
                entry_id: (int) $translation->id,
                locale: $translation->locale,
                outdated: $state->outdated ?? false,
                translated: $state?->translated_at !== null,
                status: self::status($state),
                error: $state?->status === TranslationStatus::Failed ? $state->error?->message() : null,
            );
        }

        return new self(app(TranslationConfig::class)->isReady(), $source === null || $source->trashed() ? null : (int) $source->id, $list);
    }

    /** A lost run is not shown as going on, nor a copy that its owner threw away as waiting. */
    private static function status(?TranslationState $state): ?TranslationStatus
    {
        return match ($state?->status) {
            TranslationStatus::Queued, TranslationStatus::Running => $state->isBusy() ? $state->status : null,
            TranslationStatus::Ready => EntryAutosave::query()->where('entry_id', $state->entry_id)->where('user_id', $state->requested_by)->exists() ? $state->status : null,
            default => $state?->status,
        };
    }
}
