<?php

declare(strict_types=1);

namespace App\Core\Translation\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Translation\Enums\TranslationStatus;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\EntryDocument;
use App\Core\Translation\Support\TranslationGroup;

/**
 * After a published translation was saved: when the save brought in the automatic translation that
 * waited as the requester's copy, the translation is up to date with the source it was made from.
 */
final class ConfirmTranslation
{
    public function __construct(private readonly SyncTranslations $sync) {}

    public function handle(Entry $translation): void
    {
        $state = TranslationState::query()->where('entry_id', $translation->id)->first();
        if ($state?->pending === null || $state->status !== TranslationStatus::Ready || $this->copyWaits($state)) {
            return;
        }

        // The copy is gone. Saved, or thrown away and something else saved? Its texts tell.
        $saved = json_encode(EntryDocument::of($translation), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $used = $state->pending['texts'] === [];
        foreach ($state->pending['texts'] as $text) {
            $used = $used || str_contains($saved, trim(json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), '"'));
        }
        if (! $used) {
            $state->forceFill(['status' => null, 'pending' => null])->save();

            return;
        }

        $state->matched($state->pending['snapshot']);
        $source = TranslationGroup::source($translation);
        if ($source !== null) {
            $this->sync->compare(EntryDocument::of($source), $state, $translation);
        }
    }

    private function copyWaits(TranslationState $state): bool
    {
        return EntryAutosave::query()->where('entry_id', $state->entry_id)->where('user_id', $state->requested_by)->exists();
    }
}
