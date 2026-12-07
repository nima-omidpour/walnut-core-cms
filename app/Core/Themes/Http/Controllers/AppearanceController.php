<?php

declare(strict_types=1);

namespace App\Core\Themes\Http\Controllers;

use App\Core\Themes\Actions\ActivateTheme;
use App\Core\Themes\Actions\DescribeAppearance;
use App\Core\Themes\Actions\SaveThemeSettings;
use App\Core\Themes\Http\Requests\ActivateThemeRequest;
use App\Core\Themes\Http\Requests\SaveThemeSettingsRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** The appearance API (task 3.8). Thin: all logic is in Actions. */
final class AppearanceController
{
    public function show(DescribeAppearance $describe): JsonResponse
    {
        return new JsonResponse(['data' => $describe->handle()->toArray()]);
    }

    public function activate(ActivateThemeRequest $request, ActivateTheme $activate, DescribeAppearance $describe): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $activate->handle($actor, $request->string('theme')->toString());

        return $this->show($describe);
    }

    public function settings(SaveThemeSettingsRequest $request, SaveThemeSettings $save, DescribeAppearance $describe): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $save->handle($actor, $request->string('theme')->toString(), $request->values());

        return $this->show($describe);
    }
}
