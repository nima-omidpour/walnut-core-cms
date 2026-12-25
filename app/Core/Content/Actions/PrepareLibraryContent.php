<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Blocks\PreparedContent;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
use App\Core\Content\Support\ContentActivity;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Checks the blocks of a library item like an entry's content (PrepareEntryContent: block types,
 * versions, ids, restricted blocks). A reusable block may not hold another reusable block, so
 * references never nest or loop (task 3.3). A refused change to a restricted block (raw HTML) is
 * recorded here; the caller records the accepted ones with the saved item.
 */
final class PrepareLibraryContent
{
    public function __construct(private readonly PrepareEntryContent $content) {}

    /**
     * @param  array<mixed>  $blocks  submitted content
     * @param  ReusableBlock|PageTemplate  $item  the item being saved, with its current content
     *
     * @throws RestrictedBlocksDenied
     * @throws ValidationException
     */
    public function handle(array $blocks, ReusableBlock|PageTemplate $item, User $actor): PreparedContent
    {
        try {
            $prepared = $this->content->handle($blocks, $item->content, $actor);
        } catch (RestrictedBlocksDenied $e) {
            ContentActivity::restrictedDenied($item->exists ? $item : null, $actor, $e->blocks);

            throw $e;
        }

        if ($item instanceof ReusableBlock && ($path = $this->nestedReference($prepared->blocks, 'content')) !== null) {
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
