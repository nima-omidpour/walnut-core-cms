<?php

declare(strict_types=1);

namespace App\Core\Settings\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Settings\Policies\SettingsPolicy;
use App\Core\Settings\SettingsManager;
use App\Core\Settings\SettingsRegistry;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Saves some values of a settings group. Every change is written to the activity log (module
 * "settings") with the before and after values, as docs/07 requires. Header and footer script
 * changes use their own event. Secret settings are logged as changed, never with their values.
 */
final class SaveSettingsGroup
{
    /** Kept for the existing screens and tests: the event of script changes. */
    public const LOG_NAME = ActivityLog::SETTINGS;

    public const SCRIPTS_CHANGED = 'scripts_changed';

    public const SETTINGS_CHANGED = 'settings_changed';

    private const SECRET_MASK = '••••';

    public function __construct(
        private readonly SettingsManager $settings,
        private readonly SettingsRegistry $registry,
    ) {}

    /**
     * @param  array<string, mixed>  $values  validated: only keys of the group
     * @return list<string> the keys that changed
     *
     * @throws ValidationException
     */
    public function handle(User $actor, string $group, array $values): array
    {
        $before = $this->settings->all($group);

        $changed = $this->settings->update($group, $values);

        if ($changed !== []) {
            $after = $this->settings->all($group);
            $definitions = $this->registry->definitions($group);

            $changes = [];
            foreach ($changed as $key) {
                $changes[$key] = ($definitions[$key]->secret ?? false) === true
                    ? ['before' => self::SECRET_MASK, 'after' => self::SECRET_MASK]
                    : ['before' => ActivityLog::value($before[$key] ?? null), 'after' => ActivityLog::value($after[$key] ?? null)];
            }

            ActivityLog::record(
                ActivityLog::SETTINGS,
                $group === SettingsPolicy::SCRIPTS_GROUP ? self::SCRIPTS_CHANGED : self::SETTINGS_CHANGED,
                null,
                $group,
                $changes,
                $actor,
            );
        }

        return $changed;
    }
}
