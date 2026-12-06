<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Http\Controllers;

use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\DashboardData;
use App\Core\Dashboard\Data\DashboardWidgetData;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** `GET /dashboard` (docs/04): the cards the signed-in user may see, with their data. */
final class DashboardController
{
    public function __invoke(Request $request, DashboardWidgets $widgets): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $waiting = 0;
        $cards = [];
        foreach ($widgets->visibleTo($user) as $widget) {
            $cards[] = new DashboardWidgetData(
                key: $widget->key(),
                column: $widget->column() === DashboardWidgets::SIDE ? 'side' : 'main',
                data: $widget->data($user)->toArray(),
            );
            $waiting += $widget->waiting($user);
        }

        return new JsonResponse(['data' => (new DashboardData($waiting, $cards))->toArray()]);
    }
}
