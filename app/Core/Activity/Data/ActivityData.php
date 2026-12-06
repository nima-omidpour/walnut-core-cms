<?php

declare(strict_types=1);

namespace App\Core\Activity\Data;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of the activity log. `module` is the log name (auth, users, content, media, navigation,
 * redirects, settings); `event` is what happened (created, updated, login, ...); `subject` is the
 * label of the thing it happened to at the time. `changes` lists the fields that changed.
 */
#[TypeScript]
final class ActivityData extends Data
{
    /**
     * @param  list<ActivityChangeData>  $changes
     */
    public function __construct(
        public int $id,
        public string $module,
        public string $event,
        public string $created_at,
        public ?int $user_id,
        public ?string $user_name,
        public ?string $subject,
        public array $changes,
    ) {}

    public static function fromModel(Activity $row): self
    {
        $properties = $row->properties->all();
        $user = $row->causer;
        $subject = $properties['subject_label'] ?? null;

        return new self(
            id: (int) $row->id,
            module: (string) $row->log_name,
            event: (string) ($row->event ?? $row->description),
            created_at: $row->created_at->utc()->toIso8601String(),
            user_id: $user instanceof User ? (int) $user->id : null,
            user_name: $user instanceof User ? $user->name : null,
            subject: is_string($subject) ? $subject : null,
            changes: self::changes($properties),
        );
    }

    /**
     * Reads both shapes the log holds: `changes` (field => {before, after}, which every tracked
     * write uses) and the older restricted-block entries (`before`, `after` and `block_type`).
     *
     * @param  array<string, mixed>  $properties
     * @return list<ActivityChangeData>
     */
    private static function changes(array $properties): array
    {
        $changes = [];

        if (isset($properties['changes']) && is_array($properties['changes'])) {
            foreach ($properties['changes'] as $field => $pair) {
                if (is_array($pair)) {
                    $changes[] = new ActivityChangeData(
                        field: (string) $field,
                        before: self::display($pair['before'] ?? null),
                        after: self::display($pair['after'] ?? null),
                    );
                }
            }
        } elseif (array_key_exists('before', $properties) || array_key_exists('after', $properties)) {
            $changes[] = new ActivityChangeData(
                field: 'block:'.(string) ($properties['block_type'] ?? 'block'),
                before: self::display($properties['before'] ?? null),
                after: self::display($properties['after'] ?? null),
            );
        }

        return $changes;
    }

    private static function display(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) && array_is_list($value) => implode(', ', array_map(
                fn (mixed $item): string => is_scalar($item) ? (string) $item : '',
                $value,
            )),
            is_array($value) => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }
}
