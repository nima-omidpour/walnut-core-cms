<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Controllers;

use App\Core\Api\Support\Pagination;
use App\Core\I18n\JalaliDate;
use App\Core\Media\Actions\DeleteMedia;
use App\Core\Media\Actions\UpdateMedia;
use App\Core\Media\Actions\UploadMedia;
use App\Core\Media\Data\MediaData;
use App\Core\Media\Data\MediaSummaryData;
use App\Core\Media\Enums\MediaKind;
use App\Core\Media\Http\Requests\ListMediaRequest;
use App\Core\Media\Http\Requests\UpdateMediaRequest;
use App\Core\Media\Http\Requests\UploadMediaRequest;
use App\Core\Media\Http\Resources\MediaResource;
use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaLibrary;
use App\Core\Media\Support\MediaFileGuard;
use App\Core\Media\Support\UploadLimits;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Media library API (docs/04). Authorisation is by the `can:` middleware on each route
 * (MediaPolicy); upload checks are in UploadMedia.
 */
final class MediaController
{
    public function index(ListMediaRequest $request): AnonymousResourceCollection
    {
        $base = Media::query()
            ->where('collection_name', MediaLibrary::COLLECTION)
            ->with('uploader');

        $query = QueryBuilder::for($base, $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    // The query builder splits values on commas; a search is one string.
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    $term = '%'.addcslashes($text, '%_\\').'%';
                    $query->where(fn (Builder $where) => $where
                        ->where('name', 'like', $term)
                        ->orWhere('original_name', 'like', $term)
                        ->orWhere('alt', 'like', $term)
                        ->orWhere('caption', 'like', $term));
                }),
                AllowedFilter::callback('folder', fn (Builder $query, mixed $value) => $value === 'root'
                    ? $query->whereNull('folder_id')
                    : $query->where('folder_id', (int) $value)),
                AllowedFilter::callback('kind', function (Builder $query, mixed $value): void {
                    $kind = MediaKind::from((string) $value);
                    $prefix = $kind->mimePrefix();
                    if ($prefix !== null) {
                        $query->where('mime_type', 'like', $prefix);

                        return;
                    }
                    // Documents: everything that is not an image, video or audio file.
                    $query->where(fn (Builder $where) => $where
                        ->whereNull('mime_type')
                        ->orWhere(fn (Builder $other) => $other
                            ->where('mime_type', 'not like', 'image/%')
                            ->where('mime_type', 'not like', 'video/%')
                            ->where('mime_type', 'not like', 'audio/%')));
                }),
                AllowedFilter::callback('uploaded_by', fn (Builder $query, mixed $value) => $query->where('uploaded_by', (int) $value)),
                // A Jalali month, `1405-09`, in the display timezone.
                AllowedFilter::callback('month', function (Builder $query, mixed $value): void {
                    [$year, $month] = array_map('intval', explode('-', (string) $value));
                    $start = JalaliDate::toGregorian($year, $month, 1);
                    $end = $month === 12
                        ? JalaliDate::toGregorian($year + 1, 1, 1)
                        : JalaliDate::toGregorian($year, $month + 1, 1);
                    // Timestamps are stored in UTC; the bounds are Tehran midnights.
                    $query->where('created_at', '>=', $start->utc())->where('created_at', '<', $end->utc());
                }),
            )
            ->allowedSorts('created_at', 'name', 'size')
            ->defaultSort('-created_at')
            ->allowedIncludes();

        // A stable order for equal values, so pages never overlap.
        $query->getEloquentBuilder()->orderBy('id');

        return MediaResource::collection(Pagination::paginate($query, $request));
    }

    /** File count, storage used, and what may be uploaded: for the library header and drop zone. */
    public function summary(MediaFileGuard $guard): JsonResponse
    {
        $totals = Media::query()
            ->where('collection_name', MediaLibrary::COLLECTION)
            ->selectRaw('count(*) as files, coalesce(sum(size), 0) as bytes')
            ->toBase()
            ->first();

        return new JsonResponse(['data' => (new MediaSummaryData(
            files: (int) ($totals->files ?? 0),
            bytes: (int) ($totals->bytes ?? 0),
            max_upload_bytes: UploadLimits::maxFileBytes(),
            extensions: array_keys($guard->allowed()),
        ))->toArray()]);
    }

    public function show(Request $request, Media $media): JsonResponse
    {
        $media->loadMissing('uploader');

        return new JsonResponse(['data' => MediaData::fromModel($media, $this->viewer($request))->toArray()]);
    }

    public function store(UploadMediaRequest $request, UploadMedia $upload): JsonResponse
    {
        $file = $request->upload();
        $actor = $this->viewer($request);
        abort_if($actor === null, 401);

        $media = $upload->handle($actor, (string) $file->getRealPath(), $file->getClientOriginalName(), $request->details());
        $media->load('uploader');

        return new JsonResponse(['data' => MediaData::fromModel($media, $actor)->toArray()], 201);
    }

    public function update(UpdateMediaRequest $request, Media $media, UpdateMedia $update): JsonResponse
    {
        $media = $update->handle($media, $request->mediaData());
        $media->loadMissing('uploader');

        return new JsonResponse(['data' => MediaData::fromModel($media, $this->viewer($request))->toArray()]);
    }

    public function destroy(Media $media, DeleteMedia $delete): Response
    {
        $delete->handle($media);

        return response()->noContent();
    }

    private function viewer(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }
}
