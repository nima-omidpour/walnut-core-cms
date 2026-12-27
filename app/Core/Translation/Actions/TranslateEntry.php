<?php

declare(strict_types=1);

namespace App\Core\Translation\Actions;

use App\Core\Api\Exceptions\EditConflict;
use App\Core\Content\Actions\AutosaveEntry;
use App\Core\Content\Actions\UpdateEntry;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Content\Support\SlugNormalizer;
use App\Core\Translation\Enums\TranslationError;
use App\Core\Translation\Enums\TranslationStatus;
use App\Core\Translation\Exceptions\TranslationFailed;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\EntryDocument;
use App\Core\Translation\Support\TextTranslator;
use App\Core\Translation\Support\TranslationConfig;
use App\Core\Translation\Support\TranslationGroup;
use App\Core\Translation\Support\TranslationMerger;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Translates what a translation lacks and saves it (ADR 0021). The result is never public by
 * itself: a draft is saved as a draft, and a published or scheduled translation gets it as the
 * requester's autosaved copy, which the editor offers to restore, check and save.
 */
final class TranslateEntry
{
    /** Someone may save the source or the translation while the service answers. */
    private const SAVE_ATTEMPTS = 3;

    public function __construct(
        private readonly TranslationConfig $config,
        private readonly TranslationMerger $merger,
        private readonly TextTranslator $texts,
        private readonly UpdateEntry $update,
        private readonly AutosaveEntry $autosave,
        private readonly SlugNormalizer $slugs,
        private readonly Gate $gate,
    ) {}

    /**
     * @param  float  $deadline  microtime after which no new request is started
     * @return bool false when time ran out and the job should go on in a new run
     *
     * @throws TranslationFailed
     */
    public function handle(TranslationState $state, float $deadline): bool
    {
        if (! $this->config->isReady()) {
            throw new TranslationFailed(TranslationError::Setup);
        }
        $actor = User::query()->find($state->requested_by);

        for ($attempt = 1; ; $attempt++) {
            // Read again on every attempt, so the result always fits what is stored now.
            $translation = Entry::query()->find($state->entry_id);
            $source = $translation === null ? null : TranslationGroup::source($translation);
            if ($actor === null || $translation === null || $source === null || $source->trashed()
                || ! $this->gate->forUser($actor)->allows('update', $translation)) {
                throw new TranslationFailed(TranslationError::Save);
            }

            $document = EntryDocument::of($source);
            $plan = $this->merger->plan(
                $translation->contentType(),
                $document,
                $state->snapshot,
                EntryDocument::of($translation),
                $translation->locale,
                first: $state->translated_at === null,
                actor: $actor,
            );
            $translated = $this->texts->translate($plan->texts, $translation->locale, $deadline);
            $result = $translated === null ? null : $plan->fill($translated);
            if ($result === null) {
                return false;
            }

            try {
                $this->save($state, $source, $translation, $document, $result, $plan->changed, array_values($translated), $actor);

                return true;
            } catch (EditConflict $e) {
                if ($attempt >= self::SAVE_ATTEMPTS) {
                    throw new TranslationFailed(TranslationError::Save);
                }
            } catch (ValidationException|RestrictedBlocksDenied|InvalidEntryTransition $e) {
                report($e);

                throw new TranslationFailed(TranslationError::Save);
            }
        }
    }

    /**
     * @param  array{title: string, excerpt: string|null, content: list<mixed>, fields: array<string, mixed>, terms: list<int>, seo: array{title: string|null, description: string|null, og_image_id: int|null}}  $document  the source the result was made from
     * @param  array<string, mixed>  $result
     * @param  list<string|list<array<string, mixed>>>  $translated
     */
    private function save(TranslationState $state, Entry $source, Entry $translation, array $document, array $result, bool $changed, array $translated, User $actor): void
    {
        if (! $changed) {
            $state->matched($document);

            return;
        }

        $result['updated_at'] = $translation->updated_at?->toIso8601String();
        if (AutosaveEntry::savesIntoEntry($translation)) {
            // A new draft has the original's slug; one in Persian letters is made anew from the title.
            if ($state->translated_at === null
                && preg_match('/[^\x00-\x7F]/', $translation->slug) === 1
                && $translation->slug === $this->slugs->normalize($source->slug, locale: $translation->locale)) {
                $result['slug'] = '';
            }
            $this->update->handle($translation, $result, $actor);
            $state->matched($document);

            return;
        }

        if (EntryAutosave::findFor($translation, $actor) !== null) {
            throw new TranslationFailed(TranslationError::Copy);
        }
        $this->autosave->handle($translation, $result, $actor);
        $state->pending = [
            'snapshot' => $document,
            'texts' => array_map(fn (string|array $text): string => is_string($text) ? $text : (string) collect($text)->pluck('text')->filter()->sortByDesc(mb_strlen(...))->first(), $translated),
        ];
        $state->moveTo(TranslationStatus::Ready);
    }
}
