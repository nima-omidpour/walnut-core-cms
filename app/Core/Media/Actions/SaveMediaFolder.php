<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\MediaFolder;
use Illuminate\Validation\ValidationException;

/**
 * Creates a folder, or renames and moves one. A folder can never be moved into itself or one
 * of its own subfolders.
 */
final class SaveMediaFolder
{
    /**
     * @param  array{name?: string, parent_id?: int|null}  $data
     */
    public function handle(?MediaFolder $folder, array $data): MediaFolder
    {
        $folder ??= new MediaFolder;

        if (array_key_exists('name', $data)) {
            $name = trim($data['name']);
            if ($name === '') {
                throw ValidationException::withMessages(['name' => __('Enter a name.')]);
            }
            $folder->name = $name;
        }

        if (array_key_exists('parent_id', $data)) {
            $parentId = $data['parent_id'];
            if ($parentId !== null) {
                $this->assertValidParent($folder, $parentId);
            }
            $folder->parent_id = $parentId;
        }

        $folder->save();

        return $folder;
    }

    private function assertValidParent(MediaFolder $folder, int $parentId): void
    {
        /** @var array<int, int|null> $parents */
        $parents = MediaFolder::query()->pluck('parent_id', 'id')
            ->map(fn (mixed $id): ?int => $id === null ? null : (int) $id)
            ->all();

        if (! array_key_exists($parentId, $parents)) {
            throw ValidationException::withMessages(['parent_id' => __('This folder does not exist.')]);
        }
        if (! $folder->exists) {
            return;
        }

        // Walk up from the new parent; meeting the folder itself means a loop. The step limit
        // also stops on a loop already in the data.
        $current = $parentId;
        for ($steps = 0; $current !== null && $steps <= count($parents); $steps++) {
            if ($current === $folder->id) {
                throw ValidationException::withMessages(['parent_id' => __('A folder cannot be moved into itself or one of its own folders.')]);
            }
            $current = $parents[$current] ?? null;
        }
    }
}
