<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\ReusableBlock;
use App\Core\Content\Support\ReusableBlocks;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a reusable block that no entry uses (task 3.3). An entry (trashed ones too) that
 * still refers to it would lose the blocks, so it is refused with the number of entries.
 */
final class DeleteReusableBlock
{
    public function __construct(private readonly ReusableBlocks $library) {}

    /**
     * @throws ValidationException when an entry uses it
     */
    public function handle(ReusableBlock $item): void
    {
        $used = $this->usedIn((int) $item->id);

        if ($used > 0) {
            throw ValidationException::withMessages([
                'reusable_block' => trans_choice('This reusable block is used in :count entry. Remove it from there first.|This reusable block is used in :count entries. Remove it from there first.', $used, ['count' => $used]),
            ]);
        }

        $item->delete();
        $this->library->changed();
    }

    /** How many entries hold a `reusable` block that points to the item. */
    public function usedIn(int $id): int
    {
        $count = 0;

        // The text filter is a cheap first cut; the blocks are then checked properly.
        Entry::query()->withTrashed()
            ->where('content', 'like', '%"reusable"%')
            ->select(['id', 'content'])
            ->lazyById(200)
            ->each(function (Entry $entry) use ($id, &$count): void {
                if ($this->refers($entry->content ?? [], $id)) {
                    $count++;
                }
            });

        return $count;
    }

    /**
     * @param  array<mixed>  $blocks
     */
    private function refers(array $blocks, int $id): bool
    {
        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }
            $attrs = $block['attrs'] ?? null;
            if (($block['type'] ?? null) === 'reusable' && is_array($attrs) && ($attrs['ref'] ?? null) === $id) {
                return true;
            }
            if (is_array($block['children'] ?? null) && $this->refers($block['children'], $id)) {
                return true;
            }
        }

        return false;
    }
}
