<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\AutosaveEntry;
use App\Core\Content\Actions\DiscardEntryAutosave;
use App\Core\Content\Data\AutosaveResultData;
use App\Core\Content\Data\EntryAutosaveData;
use App\Core\Content\Data\EntryData;
use App\Core\Content\Enums\AutosaveTarget;
use App\Core\Content\Http\Requests\UpdateEntryRequest;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The editor's autosave (task 1.8, AutosaveEntry): GET the signed-in user's autosaved copy (or
 * null), PUT an autosave (same body as PATCH /entries/{entry}), DELETE the copy. All need the
 * right to update the entry.
 */
final class EntryAutosaveController
{
    public function show(Request $request, Entry $entry): JsonResponse
    {
        $copy = EntryAutosave::findFor($entry, $this->actor($request));

        return new JsonResponse(['data' => $copy === null ? null : EntryAutosaveData::fromModel($copy)->toArray()]);
    }

    public function update(UpdateEntryRequest $request, Entry $entry, AutosaveEntry $autosave): JsonResponse
    {
        $actor = $this->actor($request);
        $saved = $autosave->handle($entry, $request->entryData(), $actor);

        $result = $saved instanceof EntryAutosave
            ? new AutosaveResultData(
                target: AutosaveTarget::Copy,
                saved_at: (string) $saved->updated_at?->toIso8601String(),
                entry: EntryData::fromModel($entry->refresh(), $actor),
            )
            : new AutosaveResultData(
                target: AutosaveTarget::Entry,
                saved_at: (string) $saved->updated_at?->toIso8601String(),
                entry: EntryData::fromModel($saved, $actor),
            );

        return new JsonResponse(['data' => $result->toArray()]);
    }

    public function destroy(Request $request, Entry $entry, DiscardEntryAutosave $discard): Response
    {
        $discard->handle($entry, $this->actor($request));

        return response()->noContent();
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
