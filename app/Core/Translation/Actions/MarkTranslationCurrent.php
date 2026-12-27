<?php

declare(strict_types=1);

namespace App\Core\Translation\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\EntryDocument;
use App\Core\Translation\Support\TranslationGroup;
use Illuminate\Validation\ValidationException;

/** A person says the translation matches the main language as it is now (they updated it by hand). */
final class MarkTranslationCurrent
{
    /**
     * @throws ValidationException
     */
    public function handle(Entry $translation): void
    {
        $source = $translation->locale->isDefault() ? null : TranslationGroup::source($translation);
        if ($source === null) {
            throw ValidationException::withMessages(['entry' => [__('This entry is not a translation.')]]);
        }
        $state = TranslationState::for($translation, $source);
        if ($state->isBusy()) {
            throw ValidationException::withMessages(['entry' => [__('This entry is being translated right now.')]]);
        }

        $state->matched(EntryDocument::of($source));
    }
}
