<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Events\TranslationCreated;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Starts the translation of an entry (ADR 0020): a draft in the other language with a copy of its
 * title, content, fields, terms and template, linked to it by a shared `translation_key`. From
 * then on the two are edited, published and trashed on their own. One entry per language; one in
 * the trash still counts, since it can be restored.
 */
final class CreateTranslation
{
    public function __construct(
        private readonly CreateEntry $createEntry,
        private readonly SiteLanguages $languages,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @throws ValidationException on `locale`
     * @throws InvalidEntryTransition when the entry is in the trash
     */
    public function handle(Entry $source, Locale $locale, User $actor): Entry
    {
        if ($source->trashed()) {
            throw InvalidEntryTransition::trashed();
        }
        if (! $this->languages->isEnabled($locale)) {
            $this->fail(__('This language is not switched on.'));
        }

        return $this->database->transaction(function () use ($source, $locale, $actor): Entry {
            // Locked, so two people translating at once end up in one group.
            $key = Entry::query()->whereKey($source->id)->lockForUpdate()->value('translation_key');
            if ($locale === $source->locale
                || ($key !== null && Entry::withTrashed()->where('translation_key', $key)->where('locale', $locale->value)->exists())) {
                $this->fail(__('This entry already exists in that language. Look in the trash too.'));
            }

            if ($key === null) {
                $key = (string) Str::ulid();
                $this->link($source, $key);
            }

            $copy = $this->createEntry->handle($actor, $source->contentType(), [
                'title' => $source->title,
                'slug' => $source->slug,
                'locale' => $locale,
                'content' => $source->content,
                'fields' => $source->fields,
                'excerpt' => $source->excerpt,
                'parent_id' => $this->parentIn($source, $locale),
                'template' => $source->template,
                'terms' => array_values(array_map('intval', $source->terms()->pluck('terms.id')->all())),
            ]);
            $this->link($copy, $key);
            TranslationCreated::dispatch($copy, $source);

            return $copy;
        });
    }

    /** Without touching updated_at: an editor who has the entry open must not get a conflict. */
    private function link(Entry $entry, string $key): void
    {
        Entry::query()->whereKey($entry->id)->toBase()->update(['translation_key' => $key]);
        $entry->setAttribute('translation_key', $key);
        $entry->syncOriginalAttribute('translation_key');
    }

    /** The parent page's own translation, when it has one. */
    private function parentIn(Entry $source, Locale $locale): ?int
    {
        $key = $source->parent_id === null ? null : Entry::query()->whereKey($source->parent_id)->value('translation_key');
        $id = $key === null ? null : Entry::query()->where('translation_key', $key)->where('locale', $locale->value)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['locale' => [$message]]);
    }
}
