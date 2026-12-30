<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Api\Support\Pagination;
use App\Core\Content\Actions\ApplyBulkEntryAction;
use App\Core\Content\Actions\CreateEntry;
use App\Core\Content\Actions\CreateEntryPreviewLink;
use App\Core\Content\Actions\CreateTranslation;
use App\Core\Content\Actions\PublishEntry;
use App\Core\Content\Actions\RestoreEntry;
use App\Core\Content\Actions\ScheduleEntry;
use App\Core\Content\Actions\SubmitEntryForReview;
use App\Core\Content\Actions\TrashEntry;
use App\Core\Content\Actions\UnpublishEntry;
use App\Core\Content\Actions\UpdateEntry;
use App\Core\Content\Data\EntryPreviewLinkData;
use App\Core\Content\Http\Requests\BulkEntriesRequest;
use App\Core\Content\Http\Requests\CreateTranslationRequest;
use App\Core\Content\Http\Requests\ListEntriesRequest;
use App\Core\Content\Http\Requests\ScheduleEntryRequest;
use App\Core\Content\Http\Requests\StoreEntryRequest;
use App\Core\Content\Http\Requests\UpdateEntryRequest;
use App\Core\Content\Http\Resources\EntryResource;
use App\Core\Content\Http\Resources\EntrySummaryResource;
use App\Core\Content\Models\Entry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Entries API. Authorisation is by the `can:` middleware on each route (EntryPolicy); state
 * rules are in the Actions. Thin on purpose.
 */
final class EntryController
{
    public function index(ListEntriesRequest $request): AnonymousResourceCollection
    {
        $rows = Entry::query()->with([
            'author',
            'terms.taxonomy',
            'translationState:id,entry_id,outdated',
            // Only the translations that lag behind, for the mark on their main-language entry.
            'translations' => fn (Relation $translations) => $translations
                ->select(['id', 'translation_key', 'locale'])
                ->whereHas('translationState', fn (Builder $state) => $state->where('outdated', true)),
        ]);
        $query = QueryBuilder::for($rows, $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    // The query builder splits values on commas; a search is one string.
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    $term = '%'.addcslashes($text, '%_\\').'%';
                    $query->where(fn (Builder $where) => $where
                        ->where('title', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('excerpt', 'like', $term));
                }),
                AllowedFilter::exact('type'),
                AllowedFilter::exact('status'),
                AllowedFilter::exact('locale'),
                AllowedFilter::callback('author', fn (Builder $query, mixed $value) => $query->where('author_id', (int) $value)),
                AllowedFilter::callback('term', fn (Builder $query, mixed $value) => $query->whereHas(
                    'terms',
                    fn (Builder $terms) => $terms->where('terms.id', (int) $value),
                )),
                AllowedFilter::callback('published_after', fn (Builder $query, mixed $value) => $query->where(
                    'published_at',
                    '>=',
                    Carbon::parse((string) $value)->utc(),
                )),
                AllowedFilter::callback('published_before', fn (Builder $query, mixed $value) => $query->where(
                    'published_at',
                    '<=',
                    Carbon::parse((string) $value)->utc(),
                )),
                // `only`: the trash; `with`: everything, trashed included.
                AllowedFilter::trashed(),
            )
            ->allowedSorts('title', 'published_at', 'created_at', 'updated_at')
            ->defaultSort('-updated_at')
            // Author and terms are always included; any `include` is unknown and rejected.
            ->allowedIncludes();

        Pagination::orderByIdLikeSort($query, $request, '-updated_at');

        return EntrySummaryResource::collection(Pagination::paginate($query, $request));
    }

    public function show(Entry $entry): EntryResource
    {
        return new EntryResource($entry);
    }

    public function store(StoreEntryRequest $request, CreateEntry $createEntry): JsonResponse
    {
        $entry = $createEntry->handle($this->actor($request), $request->type(), $request->entryData());

        return (new EntryResource($entry))->response()->setStatusCode(201);
    }

    public function update(UpdateEntryRequest $request, Entry $entry, UpdateEntry $updateEntry): EntryResource
    {
        return new EntryResource($updateEntry->handle($entry, $request->entryData(), $this->actor($request)));
    }

    public function destroy(Entry $entry, TrashEntry $trashEntry): EntryResource
    {
        return new EntryResource($trashEntry->handle($entry));
    }

    public function restore(Request $request, Entry $entry, RestoreEntry $restoreEntry): EntryResource
    {
        return new EntryResource($restoreEntry->handle($entry, $this->actor($request)));
    }

    public function submit(Entry $entry, SubmitEntryForReview $submit): EntryResource
    {
        return new EntryResource($submit->handle($entry));
    }

    public function publish(Entry $entry, PublishEntry $publishEntry): EntryResource
    {
        return new EntryResource($publishEntry->handle($entry));
    }

    public function schedule(ScheduleEntryRequest $request, Entry $entry, ScheduleEntry $scheduleEntry): EntryResource
    {
        return new EntryResource($scheduleEntry->handle($entry, $request->publishAt()));
    }

    public function unpublish(Entry $entry, UnpublishEntry $unpublishEntry): EntryResource
    {
        return new EntryResource($unpublishEntry->handle($entry));
    }

    /** Starts the entry's translation into another language (ADR 0020). */
    public function translate(CreateTranslationRequest $request, Entry $entry, CreateTranslation $translate): JsonResponse
    {
        $copy = $translate->handle($entry, $request->targetLocale(), $this->actor($request));

        return (new EntryResource($copy))->response()->setStatusCode(201);
    }

    public function preview(Request $request, Entry $entry, CreateEntryPreviewLink $link): JsonResponse
    {
        $preview = $link->handle($entry, $this->actor($request));
        $data = new EntryPreviewLinkData(url: $preview['url'], expires_at: $preview['expires_at']->toIso8601String());

        return new JsonResponse(['data' => $data->toArray()], 201);
    }

    public function bulk(BulkEntriesRequest $request, ApplyBulkEntryAction $bulk): JsonResponse
    {
        /** @var key-of<ApplyBulkEntryAction::ACTIONS> $action */
        $action = $request->string('action')->toString();

        return new JsonResponse(['data' => $bulk->handle($this->actor($request), $action, $request->ids())]);
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
