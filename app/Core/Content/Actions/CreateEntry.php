<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryCreated;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\ContentActivity;
use App\Core\Content\Support\EntryHierarchy;
use App\Core\Content\Support\EntryTerms;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\Locale;
use App\Core\Seo\Actions\SaveSeoMeta;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Creates an entry of a content type, always as a draft. The slug is made from the given slug, or
 * from the title, and is unique for the type and language. Custom fields are checked against the
 * type (PrepareEntryFields) and terms against its taxonomies (EntryTerms). Publishing and
 * scheduling are separate actions.
 */
final class CreateEntry
{
    /** Two people saving the same title at once can both pick a free slug; the loser retries. */
    private const SLUG_ATTEMPTS = 3;

    public function __construct(
        private readonly GenerateEntrySlug $slugs,
        private readonly EntryHierarchy $hierarchy,
        private readonly ConnectionInterface $database,
        private readonly PrepareEntryContent $content,
        private readonly SaveSeoMeta $seo,
        private readonly PrepareEntryFields $fields,
        private readonly EntryTerms $terms,
        private readonly ContentTypeRegistry $types,
    ) {}

    /**
     * @param  array{title: string, slug?: string|null, locale?: Locale|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}}  $data  validated input (terms: term ids)
     * @param  ContentType|string  $type  the content type or its name
     *
     * @throws ValidationException when the parent, a field, a term, the template or the blocks are not valid
     */
    public function handle(User $author, ContentType|string $type, array $data): Entry
    {
        $type = is_string($type) ? $this->types->resolve($type) : $type;
        $locale = $data['locale'] ?? Locale::default();
        $parentId = $data['parent_id'] ?? null;
        $this->hierarchy->assertValidParent($parentId, $type, $locale);
        $fields = $this->fields->handle($type, $data['fields'] ?? null);
        $this->terms->assertAllowed($type, $data['terms'] ?? []);
        $type->assertTemplate($data['template'] ?? null);

        try {
            $content = $this->content->handle($data['content'] ?? [], [], $author);
        } catch (RestrictedBlocksDenied $e) {
            ContentActivity::restrictedDenied(null, $author, $e->blocks);

            throw $e;
        }

        $slugSource = isset($data['slug']) && trim($data['slug']) !== '' ? $data['slug'] : $data['title'];

        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->database->transaction(function () use ($author, $type, $locale, $parentId, $slugSource, $data, $content, $fields): Entry {
                    $entry = new Entry;
                    $entry->type = $type->name;
                    $entry->locale = $locale;
                    $entry->title = $data['title'];
                    $entry->slug = $this->slugs->handle($slugSource, $type, $locale);
                    $entry->status = EntryStatus::Draft;
                    $entry->content = $content->blocks;
                    $entry->fields = $fields;
                    $entry->excerpt = $data['excerpt'] ?? null;
                    $entry->author_id = $author->id;
                    $entry->parent_id = $parentId;
                    $entry->template = $data['template'] ?? null;
                    $entry->save();

                    if (($data['terms'] ?? []) !== []) {
                        $entry->terms()->sync($data['terms']);
                    }
                    if (($data['seo'] ?? []) !== []) {
                        $this->seo->handle($entry, $data['seo']);
                    }

                    ContentActivity::restrictedChanges($entry, $author, $content->restrictedChanges);
                    EntryCreated::dispatch($entry);

                    return $entry;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::SLUG_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }
}
