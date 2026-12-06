<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use Illuminate\Validation\ValidationException;

/**
 * Rules for an entry's parent: only hierarchical types (pages, and custom types that say so)
 * have one; the parent is an existing, untrashed entry of the same type and language; and an
 * entry cannot sit under itself or under one of its own children. Errors are validation errors on `parent_id` (422).
 */
final class EntryHierarchy
{
    /** Deeper than any real site tree; stops the walk if the data is already broken. */
    private const MAX_DEPTH = 100;

    /**
     * @throws ValidationException
     */
    public function assertValidParent(?int $parentId, ContentType $type, Locale $locale, ?Entry $entry = null): void
    {
        if ($parentId === null) {
            return;
        }

        if (! $type->hierarchical) {
            $this->fail(__('Entries of this type cannot be placed under another entry.'));
        }

        if ($entry !== null && $parentId === $entry->id) {
            $this->fail(__('A page cannot be placed under itself.'));
        }

        $parent = Entry::query()->find($parentId);
        if ($parent === null || $parent->type !== $type->name || $parent->locale !== $locale) {
            $this->fail(__('Choose an existing page in the same language as the parent.'));
        }

        if ($entry !== null && $this->isDescendant($parent, $entry)) {
            $this->fail(__('A page cannot be placed under one of its own sub-pages.'));
        }
    }

    /** Whether $candidate is somewhere below $ancestor in the tree. */
    private function isDescendant(Entry $candidate, Entry $ancestor): bool
    {
        $parentId = $candidate->parent_id;

        for ($depth = 0; $parentId !== null && $depth < self::MAX_DEPTH; $depth++) {
            if ($parentId === $ancestor->id) {
                return true;
            }
            $next = Entry::withTrashed()->whereKey($parentId)->value('parent_id');
            $parentId = $next === null ? null : (int) $next;
        }

        return false;
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['parent_id' => [$message]]);
    }
}
