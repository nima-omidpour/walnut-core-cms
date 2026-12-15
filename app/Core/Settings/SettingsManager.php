<?php

declare(strict_types=1);

namespace App\Core\Settings;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\Settings\Exceptions\SettingsException;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * Reads and writes typed settings.
 *
 * - Values are validated and cast according to the group's definitions; unset settings return
 *   their default.
 * - All groups are cached together in one entry (the table is small and most pages read several
 *   groups), which is cleared whenever any group changes.
 * - Secret settings are stored encrypted and never returned by {@see publicValues()}. Updating a
 *   secret with null keeps the stored value; updating it with an empty string clears it.
 */
final class SettingsManager
{
    public const MASK = '••••';

    /** Every group's stored rows, in one cache entry (one cache read per request). */
    public const CACHE_KEY = 'walnut.settings';

    /**
     * The stored rows of every group, once read in this request or job (the manager is scoped),
     * so a page that reads many settings asks the cache store once. Null until first read.
     *
     * @var array<string, array<string, array{value: string|null, is_secret: bool}>>|null
     */
    private ?array $loaded = null;

    public function __construct(
        private readonly SettingsRegistry $registry,
        private readonly Cache $cache,
        private readonly StringEncrypter $encrypter,
        // The resolver, not a connection: the web installer switches the default connection to
        // MySQL partway through a request, after this manager was made.
        private readonly ConnectionResolverInterface $database,
        private readonly HookManager $hooks,
    ) {}

    /**
     * @throws SettingsException when the group or key is unknown
     */
    public function get(string $group, string $key): mixed
    {
        $values = $this->all($group);

        if (! array_key_exists($key, $values)) {
            throw SettingsException::unknownKey($group, $key);
        }

        return $values[$key];
    }

    /**
     * Every setting in the group, typed, with defaults filled in. Secrets are decrypted, so
     * use this for server-side code only, never for API responses.
     *
     * @return array<string, mixed>
     *
     * @throws SettingsException when the group is unknown
     */
    public function all(string $group): array
    {
        $definitions = $this->registry->definitions($group);
        $stored = $this->storedRows($group);

        $values = [];
        foreach ($definitions as $key => $definition) {
            $values[$key] = isset($stored[$key])
                ? $this->decode($definition, $stored[$key])
                : $definition->default;
        }

        return $values;
    }

    /**
     * The group as it may be shown to the admin: secret values are replaced by a mask, or null
     * when no secret is stored.
     *
     * @return array<string, mixed>
     *
     * @throws SettingsException when the group is unknown
     */
    public function publicValues(string $group): array
    {
        $definitions = $this->registry->definitions($group);
        $stored = $this->storedRows($group);
        $values = $this->all($group);

        foreach ($definitions as $key => $definition) {
            if ($definition->secret) {
                $values[$key] = isset($stored[$key]) && $values[$key] !== null ? self::MASK : null;
            }
        }

        return $values;
    }

    /**
     * Validates and saves settings. Only the given keys change.
     *
     * @param  array<string, mixed>  $values  key => new value
     * @return list<string> the keys whose value actually changed
     *
     * @throws SettingsException when the group or a key is unknown
     * @throws ValidationException when a value is invalid; nothing is saved
     */
    public function update(string $group, array $values): array
    {
        $definitions = $this->registry->definitions($group);

        foreach (array_keys($values) as $key) {
            if (! isset($definitions[$key])) {
                throw SettingsException::unknownKey($group, (string) $key);
            }
        }

        // null means "leave the stored secret alone".
        foreach ($values as $key => $value) {
            if ($definitions[$key]->secret && $value === null) {
                unset($values[$key]);
            }
        }

        $rules = [];
        foreach (array_keys($values) as $key) {
            $rules[$key] = $definitions[$key]->validationRules();
        }

        /** @var array<string, mixed> $validated */
        $validated = Validator::make($values, $rules)->validate();

        $current = $this->all($group);
        $changed = [];

        $this->database->connection()->transaction(function () use ($group, $definitions, $validated, $current, &$changed): void {
            foreach ($validated as $key => $value) {
                $definition = $definitions[$key];
                $value = $definition->type->cast($value);

                if ($value === $current[$key] && ! ($definition->secret && $value === '')) {
                    continue;
                }

                $changed[] = $key;

                if ($definition->secret && $value === '') {
                    SettingRecord::query()->where('group', $group)->where('key', $key)->delete();

                    continue;
                }

                SettingRecord::query()->updateOrCreate(
                    ['group' => $group, 'key' => $key],
                    ['value' => $this->encode($definition, $value), 'is_secret' => $definition->secret],
                );
            }
        });

        if ($changed !== []) {
            $this->forget($group);
            // Only the group and key names are passed; values could be secrets.
            $this->hooks->doAction(CoreHooks::SETTINGS_UPDATED, $group, $changed);
        }

        return $changed;
    }

    /**
     * Clears the cached settings after a group changed. All groups share one cache entry, so
     * the next read loads every group again (one small query).
     */
    public function forget(string $group): void
    {
        $this->loaded = null;
        $this->cache->forget(self::CACHE_KEY);
    }

    /**
     * Raw rows for the group, cached. Secret values are still encrypted here.
     *
     * @return array<string, array{value: string|null, is_secret: bool}>
     */
    private function storedRows(string $group): array
    {
        if ($this->loaded === null) {
            /** @var array<string, array<string, array{value: string|null, is_secret: bool}>> $all */
            $all = $this->cache->rememberForever(self::CACHE_KEY, function (): array {
                $groups = [];
                foreach (SettingRecord::query()->get() as $record) {
                    $groups[$record->group][$record->key] = [
                        'value' => $record->getRawOriginal('value'),
                        'is_secret' => $record->is_secret,
                    ];
                }

                return $groups;
            });

            $this->loaded = $all;
        }

        return $this->loaded[$group] ?? [];
    }

    private function encode(SettingDefinition $definition, #[\SensitiveParameter] mixed $value): string
    {
        $json = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $definition->secret ? $this->encrypter->encryptString($json) : $json;
    }

    /**
     * @param  array{value: string|null, is_secret: bool}  $row
     */
    private function decode(SettingDefinition $definition, array $row): mixed
    {
        if ($row['value'] === null) {
            return $definition->default;
        }

        try {
            $json = $row['is_secret'] ? $this->encrypter->decryptString($row['value']) : $row['value'];

            return $definition->type->cast(json_decode($json, true, 32, JSON_THROW_ON_ERROR));
        } catch (DecryptException|JsonException) {
            // A secret that cannot be decrypted (APP_KEY changed) or damaged JSON counts as unset.
            return $definition->default;
        }
    }
}
