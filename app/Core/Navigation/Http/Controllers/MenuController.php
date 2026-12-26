<?php

declare(strict_types=1);

namespace App\Core\Navigation\Http\Controllers;

use App\Core\I18n\Locale;
use App\Core\Navigation\Actions\DeleteMenu;
use App\Core\Navigation\Actions\SaveMenu;
use App\Core\Navigation\Actions\SaveMenuItems;
use App\Core\Navigation\Data\MenuData;
use App\Core\Navigation\Data\MenuLocationData;
use App\Core\Navigation\Data\MenuSummaryData;
use App\Core\Navigation\Http\Requests\MenuRequest;
use App\Core\Navigation\Http\Requests\SaveMenuItemsRequest;
use App\Core\Navigation\Models\Menu;
use App\Core\Themes\MenuLocationRegistry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Menus and their items (docs/04). The builder saves all items of a menu at once. */
final class MenuController
{
    public function index(): JsonResponse
    {
        $menus = Menu::query()->withCount('items')->orderBy('name')->orderBy('id')->get();

        return new JsonResponse([
            'data' => $menus->map(fn (Menu $menu) => MenuSummaryData::fromModel($menu)->toArray())->all(),
        ]);
    }

    /** The active theme's locations, each with the menu that fills it in the main language. */
    public function locations(MenuLocationRegistry $registry): JsonResponse
    {
        $assigned = Menu::query()->whereNotNull('location')->where('locale', Locale::default()->value)->pluck('id', 'location');
        $data = [];
        foreach ($registry->all() as $key => $label) {
            $id = $assigned[$key] ?? null;
            $data[] = (new MenuLocationData($key, $label, $id === null ? null : (int) $id))->toArray();
        }

        return new JsonResponse(['data' => $data]);
    }

    public function store(MenuRequest $request, SaveMenu $save): JsonResponse
    {
        $menu = $save->handle(null, $request->menuData());

        return new JsonResponse(['data' => MenuData::fromModel($menu)->toArray()], 201);
    }

    public function show(Menu $menu): JsonResponse
    {
        return new JsonResponse(['data' => MenuData::fromModel($menu)->toArray()]);
    }

    public function update(MenuRequest $request, Menu $menu, SaveMenu $save): JsonResponse
    {
        return new JsonResponse(['data' => MenuData::fromModel($save->handle($menu, $request->menuData()))->toArray()]);
    }

    public function items(SaveMenuItemsRequest $request, Menu $menu, SaveMenuItems $save): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return new JsonResponse(['data' => MenuData::fromModel($save->handle($menu, $request->items(), $actor))->toArray()]);
    }

    public function destroy(Menu $menu, DeleteMenu $delete): Response
    {
        $delete->handle($menu);

        return response()->noContent();
    }
}
