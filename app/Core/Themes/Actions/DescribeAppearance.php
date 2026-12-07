<?php

declare(strict_types=1);

namespace App\Core\Themes\Actions;

use App\Core\Themes\Data\AppearanceData;
use App\Core\Themes\Data\ThemeData;
use App\Core\Themes\Data\ThemeSettingData;
use App\Core\Themes\Exceptions\InvalidThemeException;
use App\Core\Themes\ThemeManager;
use App\Core\Themes\ThemeRepository;

/**
 * What the appearance screen shows: every theme folder (broken ones with their problems), which
 * one is in use, and that theme's settings with their values.
 */
final class DescribeAppearance
{
    public function __construct(
        private readonly ThemeRepository $repository,
        private readonly ThemeManager $themes,
    ) {}

    public function handle(): AppearanceData
    {
        $active = $this->themes->active()?->slug;
        $list = [];

        foreach ($this->repository->all() as $slug => $theme) {
            $slug = (string) $slug;
            $problems = [];
            try {
                // Also checks the core version and the parent.
                $this->themes->chainFor($slug);
            } catch (InvalidThemeException $e) {
                $problems = $e->errors;
            }

            $manifest = $theme instanceof InvalidThemeException ? null : $theme;
            $list[] = new ThemeData(
                slug: $slug,
                name: $manifest === null ? $slug : $manifest->name,
                version: $manifest?->version,
                description: $manifest?->description,
                parent: $manifest?->parent,
                active: $slug === $active,
                problems: $problems,
            );
        }

        $values = $this->themes->settingValues();
        $settings = [];
        foreach ($this->themes->settings() as $key => $setting) {
            $settings[] = ThemeSettingData::fromSetting($setting, $values[$key] ?? $setting->default);
        }

        return new AppearanceData($list, $active, $settings, $this->themes->problems());
    }
}
