<?php

declare(strict_types=1);

namespace App\Core\Settings\Actions;

use App\Core\Settings\Policies\SettingsPolicy;
use App\Core\Settings\SettingsManager;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Saves some values of a settings group. Script changes are written to the activity log (log
 * name "settings") with the before and after values, as docs/07 requires; other groups are
 * logged by the settings.updated hook.
 */
final class SaveSettingsGroup
{
    public const LOG_NAME = 'settings';

    public const SCRIPTS_CHANGED = 'scripts_changed';

    public function __construct(
        private readonly SettingsManager $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $values  validated: only keys of the group
     * @return list<string> the keys that changed
     *
     * @throws ValidationException
     */
    public function handle(User $actor, string $group, array $values): array
    {
        $before = $group === SettingsPolicy::SCRIPTS_GROUP ? $this->settings->all($group) : [];

        $changed = $this->settings->update($group, $values);

        if ($group === SettingsPolicy::SCRIPTS_GROUP && $changed !== []) {
            $after = $this->settings->all($group);
            $details = [];
            foreach ($changed as $key) {
                $details[$key] = ['before' => $before[$key] ?? null, 'after' => $after[$key] ?? null];
            }

            activity(self::LOG_NAME)
                ->event(self::SCRIPTS_CHANGED)
                ->causedBy($actor)
                ->withProperties(['group' => $group, 'changes' => $details])
                ->log(self::SCRIPTS_CHANGED);
        }

        return $changed;
    }
}
