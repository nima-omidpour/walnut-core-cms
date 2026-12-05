<?php

declare(strict_types=1);

namespace App\Core\Settings\Http\Controllers;

use App\Core\Settings\Actions\SaveSettingsGroup;
use App\Core\Settings\Data\SettingFieldData;
use App\Core\Settings\Data\SettingsGroupData;
use App\Core\Settings\Http\Requests\UpdateSettingsRequest;
use App\Core\Settings\SettingsManager;
use App\Core\Settings\SettingsRegistry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** Settings groups (docs/04). Only groups the user may view are listed. */
final class SettingsController
{
    public function index(SettingsRegistry $registry, SettingsManager $settings): JsonResponse
    {
        $user = $this->actor();
        $data = [];
        foreach (array_keys($registry->groups()) as $name) {
            if (Gate::forUser($user)->denies('settings.view', $name)) {
                continue;
            }
            $data[] = $this->group($registry, $settings, $name)->toArray();
        }

        return new JsonResponse(['data' => $data]);
    }

    public function update(
        UpdateSettingsRequest $request,
        string $group,
        SaveSettingsGroup $save,
        SettingsRegistry $registry,
        SettingsManager $settings,
    ): JsonResponse {
        $save->handle($this->actor(), $group, $request->values());

        return new JsonResponse(['data' => $this->group($registry, $settings, $group)->toArray()]);
    }

    public function updateScripts(UpdateSettingsRequest $request, SaveSettingsGroup $save, SettingsRegistry $registry, SettingsManager $settings): JsonResponse
    {
        return $this->update($request, 'scripts', $save, $registry, $settings);
    }

    private function group(SettingsRegistry $registry, SettingsManager $settings, string $name): SettingsGroupData
    {
        $fields = [];
        foreach ($registry->definitions($name) as $key => $definition) {
            $fields[] = SettingFieldData::fromDefinition($key, $definition);
        }

        return new SettingsGroupData(
            name: $name,
            fields: $fields,
            values: $settings->publicValues($name),
        );
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }
}
