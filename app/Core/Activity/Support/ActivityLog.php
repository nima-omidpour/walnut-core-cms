<?php

declare(strict_types=1);

namespace App\Core\Activity\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes to the activity log (spatie/laravel-activitylog, docs/07 "Logs", task 2.6). Every entry
 * has a module (the log name, one of MODULES), an event, the user who acted (spatie fills it
 * from the signed-in user; jobs and console commands have none), the subject and its label at
 * the time, and `changes`: field => {before, after}. Values are stored as scalars or lists of
 * scalars; passwords, tokens and secret settings are never passed in.
 */
final class ActivityLog
{
    public const AUTH = 'auth';

    public const USERS = 'users';

    public const CONTENT = 'content';

    public const MEDIA = 'media';

    public const NAVIGATION = 'navigation';

    public const REDIRECTS = 'redirects';

    public const FORMS = 'forms';

    public const SETTINGS = 'settings';

    /** Backups and other system tools (task 2.7). */
    public const SYSTEM = 'system';

    /** Every module that writes to the log, in the order the screen lists them. */
    public const MODULES = [self::AUTH, self::USERS, self::CONTENT, self::MEDIA, self::NAVIGATION, self::REDIRECTS, self::FORMS, self::SETTINGS, self::SYSTEM];

    private const MAX_VALUE_LENGTH = 500;

    /**
     * @param  array<string, array{before: mixed, after: mixed}>  $changes  from diff()
     * @param  User|null  $causer  who acted; null takes the signed-in user, if any
     */
    public static function record(string $module, string $event, ?Model $subject, string $label, array $changes = [], ?User $causer = null): void
    {
        $logger = activity($module)
            ->event($event)
            ->withProperties([
                'subject_label' => self::text($label),
                'changes' => $changes,
            ]);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        if ($causer !== null) {
            $logger->causedBy($causer);
        }

        $logger->log($event);
    }

    /**
     * The fields whose values differ, as field => {before, after}. Missing keys count as null.
     *
     * Whole values are compared and shortened only afterwards, so a change near the end of a long
     * text is still recorded; it is then shown from just before the first difference. A group of
     * named values (a form's settings) gives one field for each that changed, `settings.notify`.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{before: mixed, after: mixed}>
     */
    public static function diff(array $before, array $after): array
    {
        $changes = [];

        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;

            if (self::isGroup($old) || self::isGroup($new)) {
                foreach (self::diff(self::group($old), self::group($new)) as $key => $change) {
                    $changes[$field.'.'.$key] = $change;
                }

                continue;
            }
            if (self::full($old) === self::full($new)) {
                continue;
            }

            [$old, $new] = [self::full($old), self::full($new)];
            if (is_string($old) && is_string($new)) {
                [$old, $new] = self::fromFirstDifference($old, $new);
            }
            $changes[(string) $field] = ['before' => self::value($old), 'after' => self::value($new)];
        }

        return $changes;
    }

    /**
     * A value the log can store: scalars as they are, dates as ISO 8601 (UTC), lists of scalars
     * as lists. Anything else becomes a short JSON string.
     */
    public static function value(mixed $value): mixed
    {
        $value = self::full($value);

        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => is_string($item) ? self::text($item) : $item, $value);
        }

        return is_string($value) ? self::text($value) : $value;
    }

    /** The same, at full length. */
    private static function full(mixed $value): mixed
    {
        if ($value instanceof CarbonInterface) {
            return $value->utc()->toIso8601String();
        }

        return is_array($value) && ! self::isFlatList($value)
            ? (string) json_encode($value, JSON_UNESCAPED_UNICODE)
            : $value;
    }

    /** An array with names for keys. */
    private static function isGroup(mixed $value): bool
    {
        return is_array($value) && $value !== [] && ! array_is_list($value);
    }

    /**
     * @return array<string, mixed>
     */
    private static function group(mixed $value): array
    {
        $group = [];
        foreach (is_array($value) ? $value : [] as $key => $item) {
            $group[(string) $key] = $item;
        }

        return $group;
    }

    /**
     * Two texts that differ only after what the log keeps are both cut to start a little before
     * the difference.
     *
     * @return array{0: string, 1: string}
     */
    private static function fromFirstDifference(string $before, string $after): array
    {
        if (self::text($before) !== self::text($after)) {
            return [$before, $after];
        }

        // The number of equal bytes at the start; mb_strcut never splits a character.
        $same = strspn($before ^ $after, "\0");
        $start = max(0, $same - 200);

        return ['…'.mb_strcut($before, $start, null, 'UTF-8'), '…'.mb_strcut($after, $start, null, 'UTF-8')];
    }

    /**
     * @param  array<mixed>  $value
     */
    private static function isFlatList(array $value): bool
    {
        if (! array_is_list($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (! is_scalar($item) && $item !== null) {
                return false;
            }
        }

        return true;
    }

    private static function text(string $value): string
    {
        return mb_strimwidth($value, 0, self::MAX_VALUE_LENGTH, '…');
    }
}
