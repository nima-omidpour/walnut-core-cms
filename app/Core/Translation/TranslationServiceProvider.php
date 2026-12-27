<?php

declare(strict_types=1);

namespace App\Core\Translation;

use App\Core\Content\Events\EntryPublished;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TranslationCreated;
use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Settings\Groups\TranslationSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Translation\Actions\ConfirmTranslation;
use App\Core\Translation\Actions\SyncTranslations;
use App\Core\Translation\Contracts\Translator;
use App\Core\Translation\Models\TranslationState;
use App\Core\Translation\Support\ChatTranslator;
use App\Core\Translation\Support\TranslationGroup;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Keeps translations up to date with the main language, and translates them automatically when the
 * owner set up a service (ADR 0021). A module can bind its own {@see Translator}.
 */
final class TranslationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(Translator::class, ChatTranslator::class);
    }

    public function boot(): void
    {
        // These events come after the save is committed, so a problem here never undoes it.
        Event::listen(TranslationCreated::class, fn (TranslationCreated $event) => $this->safely(function () use ($event): void {
            $source = $event->entry->locale->isDefault() ? null : TranslationGroup::source($event->entry);
            if ($source !== null) {
                TranslationState::for($event->entry, $source);
            }
        }));
        Event::listen([EntryUpdated::class, EntryPublished::class], fn (EntryUpdated|EntryPublished $event) => $this->safely(
            fn () => $event->entry->locale->isDefault()
                ? $this->app->make(SyncTranslations::class)->handle($event->entry)
                : $this->app->make(ConfirmTranslation::class)->handle($event->entry),
        ));

        // The key belongs to the address it was entered for: with a new address it is forgotten,
        // so nobody can have it sent somewhere else by changing the address alone.
        $this->app->make(HookManager::class)->action(CoreHooks::SETTINGS_UPDATED, function (string $group, array $changed): void {
            if ($group === TranslationSettings::name() && in_array('base_url', $changed, true) && ! in_array('api_key', $changed, true)) {
                $this->app->make(SettingsManager::class)->update($group, ['api_key' => '']);
            }
        });

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }

    private function safely(callable $work): void
    {
        try {
            $work();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
