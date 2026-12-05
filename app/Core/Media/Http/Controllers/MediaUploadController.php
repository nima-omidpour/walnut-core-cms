<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Controllers;

use App\Core\Media\Actions\AppendUploadChunk;
use App\Core\Media\Actions\CancelChunkedUpload;
use App\Core\Media\Actions\CompleteChunkedUpload;
use App\Core\Media\Actions\StartChunkedUpload;
use App\Core\Media\Data\MediaData;
use App\Core\Media\Data\MediaUploadData;
use App\Core\Media\Http\Requests\CompleteUploadRequest;
use App\Core\Media\Http\Requests\StartUploadRequest;
use App\Core\Media\Http\Requests\UploadChunkRequest;
use App\Core\Media\Models\MediaUpload;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Chunked uploads (docs/04, docs/07): start, send chunks in order, complete. Only the user who
 * started an upload can touch it (MediaUploadPolicy).
 */
final class MediaUploadController
{
    public function store(StartUploadRequest $request, StartChunkedUpload $start): JsonResponse
    {
        $upload = $start->handle(
            $this->actor($request),
            $request->string('name')->toString(),
            $request->integer('size'),
            $request->filled('folder_id') ? $request->integer('folder_id') : null,
        );

        return new JsonResponse(['data' => MediaUploadData::fromModel($upload)->toArray()], 201);
    }

    public function chunk(UploadChunkRequest $request, MediaUpload $upload, AppendUploadChunk $append): JsonResponse
    {
        $upload = $append->handle($upload, $request->integer('index'), $request->chunk());

        return new JsonResponse(['data' => MediaUploadData::fromModel($upload)->toArray()]);
    }

    public function complete(CompleteUploadRequest $request, MediaUpload $upload, CompleteChunkedUpload $complete): JsonResponse
    {
        $actor = $this->actor($request);
        $media = $complete->handle($upload, $actor, $request->details());
        $media->load('uploader');

        return new JsonResponse(['data' => MediaData::fromModel($media, $actor)->toArray()], 201);
    }

    public function destroy(MediaUpload $upload, CancelChunkedUpload $cancel): Response
    {
        $cancel->handle($upload);

        return response()->noContent();
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
