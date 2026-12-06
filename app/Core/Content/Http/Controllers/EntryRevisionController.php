<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\RestoreRevision;
use App\Core\Content\Data\RevisionData;
use App\Core\Content\Data\RevisionDetailData;
use App\Core\Content\Http\Requests\RestoreRevisionRequest;
use App\Core\Content\Http\Resources\EntryResource;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Revision;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * An entry's revisions (task 3.1): the list, one revision to compare, and restore. All need the
 * right to update the entry (the revisions hold what an editor could change, HTML blocks
 * included).
 */
final class EntryRevisionController
{
    public function index(Entry $entry): JsonResponse
    {
        $revisions = Revision::query()
            ->with('user')
            ->where('entry_id', $entry->id)
            ->orderByDesc('id')
            ->get();

        return new JsonResponse(['data' => $revisions->map(fn (Revision $revision): array => RevisionData::fromModel($revision)->toArray())->all()]);
    }

    public function show(Entry $entry, Revision $revision): JsonResponse
    {
        $this->ensureBelongs($entry, $revision);

        return new JsonResponse(['data' => RevisionDetailData::fromModel($revision)->toArray()]);
    }

    public function restore(RestoreRevisionRequest $request, Entry $entry, Revision $revision, RestoreRevision $restore): EntryResource
    {
        $this->ensureBelongs($entry, $revision);
        /** @var User $actor */
        $actor = $request->user();

        return new EntryResource($restore->handle($entry, $revision, $actor, $request->updatedAt()));
    }

    /** A revision is only reachable through its own entry (an id of another entry is a 404). */
    private function ensureBelongs(Entry $entry, Revision $revision): void
    {
        abort_unless((int) $revision->entry_id === (int) $entry->id, 404);
    }
}
