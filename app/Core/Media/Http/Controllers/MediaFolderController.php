<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Controllers;

use App\Core\Media\Actions\DeleteMediaFolder;
use App\Core\Media\Actions\SaveMediaFolder;
use App\Core\Media\Data\MediaFolderData;
use App\Core\Media\Http\Requests\MediaFolderRequest;
use App\Core\Media\Models\MediaFolder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Media folders (docs/04): every folder in one list; the admin builds the tree from parent_id. */
final class MediaFolderController
{
    public function index(): JsonResponse
    {
        $folders = MediaFolder::query()->withCount('media')->orderBy('name')->orderBy('id')->get();

        return new JsonResponse([
            'data' => $folders->map(fn (MediaFolder $folder) => MediaFolderData::fromModel($folder)->toArray())->all(),
        ]);
    }

    public function store(MediaFolderRequest $request, SaveMediaFolder $save): JsonResponse
    {
        $folder = $save->handle(null, $request->folderData());

        return new JsonResponse(['data' => $this->data($folder)], 201);
    }

    public function update(MediaFolderRequest $request, MediaFolder $folder, SaveMediaFolder $save): JsonResponse
    {
        return new JsonResponse(['data' => $this->data($save->handle($folder, $request->folderData()))]);
    }

    public function destroy(MediaFolder $folder, DeleteMediaFolder $delete): Response
    {
        $delete->handle($folder);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function data(MediaFolder $folder): array
    {
        $folder->loadCount('media');

        return MediaFolderData::fromModel($folder)->toArray();
    }
}
