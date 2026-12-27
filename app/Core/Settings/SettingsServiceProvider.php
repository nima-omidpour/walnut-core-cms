<?php

declare(strict_types=1);

namespace App\Core\Settings;

use App\Core\Modules\PermissionRegistry;
use App\Core\Settings\Groups\AppearanceSettings;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\Groups\LanguageSettings;
use App\Core\Settings\Groups\LoginSettings;
use App\Core\Settings\Groups\MaintenanceSettings;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\Groups\ScriptsSettings;
use App\Core\Settings\Groups\SecuritySettings;
use App\Core\Settings\Groups\SeoSettings;
use App\Core\Settings\Groups\TranslationSettings;
use App\Core\Settings\Policies\SettingsPolicy;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * The settings registry and manager, the settings.* permissions and their abilities, and the
 * settings API (task 1.14).
 */
final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsRegistry::class, static function (): SettingsRegistry {
            $registry = new SettingsRegistry;
            $registry->register(AppearanceSettings::class);
            $registry->register(GeneralSettings::class);
            $registry->register(LanguageSettings::class);
            $registry->register(TranslationSettings::class);
            $registry->register(ReadingSettings::class);
            $registry->register(SeoSettings::class);
            $registry->register(LoginSettings::class);
            $registry->register(MaintenanceSettings::class);
            $registry->register(SecuritySettings::class);
            $registry->register(ScriptsSettings::class);

            return $registry;
        });

        // Scoped: groups are remembered for one request or queued job only (see SettingsManager).
        $this->app->scoped(SettingsManager::class);
    }

    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Settings', SettingsPolicy::PERMISSIONS);

        Gate::define('settings.viewAny', fn (User $user): bool => $this->policy()->viewAny($user));
        // The group is optional: without it the ability only asks whether the user holds the
        // permission, which is how the signed-in user's permission list is built (UserPayload) and
        // how the dashboard decides what to show. Requiring it made that check throw for everyone
        // except Super Admin, who passes Gate::before, so no one else could sign in.
        Gate::define('settings.view', fn (User $user, ?string $group = null): bool => $group === null
            ? $user->checkPermissionTo('settings.view')
            : $this->policy()->view($user, $group));
        Gate::define('settings.update', fn (User $user, ?string $group = null): bool => $group === null
            ? $user->checkPermissionTo('settings.update')
            : $this->policy()->update($user, $group));
        Gate::define('settings.scripts.update', fn (User $user): bool => $this->policy()->update($user, SettingsPolicy::SCRIPTS_GROUP));

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }

    private function policy(): SettingsPolicy
    {
        return $this->app->make(SettingsPolicy::class);
    }
}
