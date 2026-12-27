<?php

declare(strict_types=1);

namespace App\Core\Translation\Actions;

use App\Core\Content\Actions\AutosaveEntry;
use App\Core\Content\Actions\CreateTranslation;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\I18n\Locale;
use App\Core\Translation\Enums\TranslationError;
use App\Core\Translation\Enums\TranslationStatus;
use App\Core\Translation\Jobs\TranslateEntryJob;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\TranslationConfig;
use App\Core\Translation\Support\TranslationGroup;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Queues the automatic translation of an entry into some languages (ADR 0021), always from the
 * main language. A language without a translation gets a draft first. The user needs the right to
 * create entries for a new translation and to edit an existing one.
 */
final class RequestTranslation
{
    public function __construct(
        private readonly TranslationConfig $config,
        private readonly CreateTranslation $create,
        private readonly Gate $gate,
    ) {}

    /**
     * @param  list<Locale>  $locales
     *
     * @throws AuthorizationException
     * @throws InvalidEntryTransition when the main-language entry is in the trash
     * @throws ValidationException on `locales`
     */
    public function handle(Entry $entry, array $locales, User $actor): void
    {
        if (! $this->config->isReady()) {
            $this->fail(TranslationError::Setup->message());
        }
        $source = TranslationGroup::source($entry);
        if ($source === null) {
            $this->fail(__('Automatic translation starts from the main language, and this entry has no text in it.'));
        }
        if ($source->trashed()) {
            throw InvalidEntryTransition::trashed();
        }

        $gate = $this->gate->forUser($actor);
        $translations = TranslationGroup::translations($source);

        // Every language is checked before the first one starts.
        foreach ($locales as $locale) {
            $translation = $translations[$locale->value] ?? null;
            if ($locale->isDefault()) {
                $this->fail(__('Automatic translation starts from the main language.'));
            }
            if ($translation === null) {
                $gate->authorize('create', Entry::class);

                continue;
            }
            if ($translation->trashed()) {
                $this->fail(__('The translation is in the trash. Restore it first.'));
            }
            $gate->authorize('update', $translation);
            if (! AutosaveEntry::savesIntoEntry($translation) && EntryAutosave::findFor($translation, $actor) !== null) {
                $this->fail(TranslationError::Copy->message());
            }
        }

        foreach ($locales as $locale) {
            $translation = $translations[$locale->value] ?? $this->create->handle($source, $locale, $actor);
            $state = TranslationState::for($translation, $source);
            if ($state->isBusy()) {
                continue;
            }
            $run = (string) Str::ulid();
            $state->forceFill(['run' => $run, 'requested_by' => $actor->id, 'pending' => null]);
            $state->moveTo(TranslationStatus::Queued);
            TranslateEntryJob::dispatch($state->id, $run)->afterCommit();
        }
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['locales' => [$message]]);
    }
}
