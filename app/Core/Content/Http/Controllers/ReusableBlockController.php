<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\DeleteReusableBlock;
use App\Core\Content\Actions\SaveReusableBlock;
use App\Core\Content\Data\LibraryItemData;
use App\Core\Content\Http\Requests\LibraryItemRequest;
use App\Core\Content\Models\ReusableBlock;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Reusable blocks of the content library (task 3.3). Authorised by LibraryPolicy in the routes.
 */
final class ReusableBlockController
{
    public function index(): JsonResponse
    {
        $items = ReusableBlock::query()->with('creator')->orderBy('name')->orderBy('id')->get();

        return new JsonResponse(['data' => $items->map(fn (ReusableBlock $item): array => LibraryItemData::fromModel($item)->toArray())->all()]);
    }

    public function store(LibraryItemRequest $request, SaveReusableBlock $save): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return new JsonResponse(['data' => $this->data($save->handle($actor, $request->item()))], 201);
    }

    public function update(LibraryItemRequest $request, ReusableBlock $reusableBlock, SaveReusableBlock $save): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return new JsonResponse(['data' => $this->data($save->handle($actor, $request->item(), $reusableBlock))]);
    }

    public function destroy(ReusableBlock $reusableBlock, DeleteReusableBlock $delete): Response
    {
        $delete->handle($reusableBlock);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function data(ReusableBlock $item): array
    {
        return LibraryItemData::fromModel($item->load('creator'))->toArray();
    }
}
