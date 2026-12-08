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
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{before: mixed, after: mixed}>
     */
    public static function diff(array $before, array $after): array
    {
        $changes = [];

        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $field) {
            $old = self::value($before[$field] ?? null);
            $new = self::value($after[$field] ?? null);

            if ($old !== $new) {
                $changes[(string) $field] = ['before' => $old, 'after' => $new];
            }
        }

        return $changes;
    }

    /**
     * A value the log can store: scalars as they are, dates as ISO 8601 (UTC), lists of scalars
     * as lists. Anything else becomes a short JSON string.
     */
    public static function value(mixed $value): mixed
    {
        if ($value instanceof CarbonInterface) {
            return $value->utc()->toIso8601String();
        }

        if (is_array($value)) {
            if (self::isFlatList($value)) {
                return array_map(fn (mixed $item): mixed => is_string($item) ? self::text($item) : $item, $value);
            }

            return self::text((string) json_encode($value, JSON_UNESCAPED_UNICODE));
        }

        if (is_string($value)) {
            return self::text($value);
        }

        return $value;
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
