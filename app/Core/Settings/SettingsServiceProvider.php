<?php

declare(strict_types=1);

namespace App\Core\Settings;

use App\Core\Settings\Groups\GeneralSettings;
use Illuminate\Support\ServiceProvider;

final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsRegistry::class, static function (): SettingsRegistry {
            $registry = new SettingsRegistry;
            $registry->register(GeneralSettings::class);

            return $registry;
        });

        $this->app->singleton(SettingsManager::class);
    }
}
