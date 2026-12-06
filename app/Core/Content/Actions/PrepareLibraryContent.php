<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Checks the blocks of a library item like an entry's content (PrepareEntryContent: block types,
 * versions, ids, restricted blocks). A reusable block may not hold another reusable block, so
 * references never nest or loop (task 3.3).
 */
final class PrepareLibraryContent
{
    public function __construct(private readonly PrepareEntryContent $content) {}

    /**
     * @param  array<mixed>  $blocks  submitted content
     * @param  array<mixed>  $stored  the item's current content
     * @return list<array<mixed>>
     *
     * @throws ValidationException
     */
    public function handle(array $blocks, array $stored, User $actor, bool $reusable): array
    {
        $prepared = $this->content->handle($blocks, $stored, $actor)->blocks;

        if ($reusable && ($path = $this->nestedReference($prepared, 'content')) !== null) {
            throw ValidationException::withMessages([
                $path.'.type' => __('A reusable block cannot contain another reusable block.'),
            ]);
        }

        return $prepared;
    }

    /**
     * @param  array<mixed>  $blocks
     */
    private function nestedReference(array $blocks, string $path): ?string
    {
        foreach ($blocks as $index => $block) {
            if (! is_array($block)) {
                continue;
            }
            $at = $path.'.'.$index;
            if (($block['type'] ?? null) === 'reusable') {
                return $at;
            }
            if (is_array($block['children'] ?? null) && ($found = $this->nestedReference($block['children'], $at.'.children')) !== null) {
                return $found;
            }
        }

        return null;
    }
}
