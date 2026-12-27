<?php

declare(strict_types=1);

namespace App\Core\Translation\Actions;

use App\Core\Content\Actions\AutosaveEntry;
use App\Core\Content\Actions\UpdateEntry;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\EntryDocument;
use App\Core\Translation\Support\TranslationGroup;
use App\Core\Translation\Support\TranslationMerger;
use Throwable;

/**
 * After the main-language entry changed (ADR 0021): copies changed values (numbers, pictures,
 * choices, terms) into its translations and marks those whose texts now lag behind. No text is
 * translated here and no service is called, so it works without one.
 *
 * It runs after the save it follows: a translation that cannot take a value is reported and
 * marked, and never fails that save.
 */
final class SyncTranslations
{
    public function __construct(
        private readonly TranslationMerger $merger,
        private readonly UpdateEntry $update,
    ) {}

    public function handle(Entry $source): void
    {
        if (! $source->locale->isDefault() || $source->translation_key === null || $source->trashed()) {
            return;
        }

        $document = EntryDocument::of($source);
        foreach (TranslationGroup::translations($source) as $translation) {
            if ($translation->trashed()) {
                continue;
            }
            $state = TranslationState::for($translation, $source);

            try {
                $translation = $this->copyValues($source, $document, $state, $translation);
            } catch (Throwable $e) {
                report($e);
            }
            $this->compare($document, $state, $translation);
        }
    }

    /**
     * Compares one translation with the source and stores the result.
     *
     * @param  array{title: string, excerpt: string|null, content: list<mixed>, fields: array<string, mixed>, terms: list<int>, seo: array{title: string|null, description: string|null, og_image_id: int|null}}  $document  the source
     */
    public function compare(array $document, TranslationState $state, Entry $translation): void
    {
        $plan = $this->merger->plan($translation->contentType(), $document, $state->snapshot, EntryDocument::of($translation), $translation->locale);

        $state->forceFill($plan->changed ? ['outdated' => true] : ['outdated' => false, 'snapshot' => $document])->save();
    }

    /**
     * @param  array{title: string, excerpt: string|null, content: list<mixed>, fields: array<string, mixed>, terms: list<int>, seo: array{title: string|null, description: string|null, og_image_id: int|null}}  $document
     */
    private function copyValues(Entry $source, array $document, TranslationState $state, Entry $translation): Entry
    {
        // Unfinished work on the original does not reach a translation visitors can already see.
        $isDraft = AutosaveEntry::savesIntoEntry($translation);
        if (! $isDraft && $source->status !== EntryStatus::Published) {
            return $translation;
        }

        $current = $this->merger->upgraded(EntryDocument::of($translation));
        $values = $this->merger->values($translation->contentType(), $document, $state->snapshot, $current, $translation->locale);

        // Without a user: the values come from an entry that was checked when it was saved.
        return $values == $current ? $translation : $this->update->handle($translation, $values, null, revision: ! $isDraft);
    }
}
