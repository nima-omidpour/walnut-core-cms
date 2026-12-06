<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\DeletePageTemplate;
use App\Core\Content\Actions\SavePageTemplate;
use App\Core\Content\Data\LibraryItemData;
use App\Core\Content\Http\Requests\LibraryItemRequest;
use App\Core\Content\Models\PageTemplate;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Page templates of the content library (task 3.3). Authorised by LibraryPolicy in the routes.
 */
final class PageTemplateController
{
    public function index(): JsonResponse
    {
        $items = PageTemplate::query()->with('creator')->orderBy('name')->orderBy('id')->get();

        return new JsonResponse(['data' => $items->map(fn (PageTemplate $item): array => LibraryItemData::fromModel($item)->toArray())->all()]);
    }

    public function store(LibraryItemRequest $request, SavePageTemplate $save): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return new JsonResponse(['data' => $this->data($save->handle($actor, $request->item()))], 201);
    }

    public function update(LibraryItemRequest $request, PageTemplate $pageTemplate, SavePageTemplate $save): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return new JsonResponse(['data' => $this->data($save->handle($actor, $request->item(), $pageTemplate))]);
    }

    public function destroy(PageTemplate $pageTemplate, DeletePageTemplate $delete): Response
    {
        $delete->handle($pageTemplate);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function data(PageTemplate $item): array
    {
        return LibraryItemData::fromModel($item->load('creator'))->toArray();
    }
}
