<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaFolder;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a folder without deleting anything in it: its files and subfolders move up to its
 * parent folder (or the top level).
 */
final class DeleteMediaFolder
{
    public function handle(MediaFolder $folder): void
    {
        DB::transaction(function () use ($folder): void {
            MediaFolder::query()->where('parent_id', $folder->id)->update(['parent_id' => $folder->parent_id]);
            Media::query()->where('folder_id', $folder->id)->update(['folder_id' => $folder->parent_id]);
            $folder->delete();
        });
    }
}
