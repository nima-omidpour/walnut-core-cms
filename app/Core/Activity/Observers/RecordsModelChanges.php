<?php

declare(strict_types=1);

namespace App\Core\Activity\Observers;

use App\Core\Activity\Support\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Model observer for the tracked models (TrackedModels): records creation, changes to the listed
 * fields, moving to and from the trash, and deletion. Laravel fires these events inside the
 * write's transaction, so a rolled-back write leaves no entry behind.
 */
final class RecordsModelChanges
{
    /**
     * @param  list<string>  $attributes  the only fields that are recorded
     */
    public function __construct(
        private readonly string $module,
        private readonly array $attributes,
        private readonly string $label,
    ) {}

    public function created(Model $model): void
    {
        $after = array_intersect_key($model->getAttributes(), array_flip($this->attributes));

        ActivityLog::record($this->module, 'created', $model, $this->labelOf($model), ActivityLog::diff([], $after));
    }

    public function updated(Model $model): void
    {
        $changed = array_values(array_intersect(array_keys($model->getChanges()), $this->attributes));
        if ($changed === []) {
            return;
        }

        $before = [];
        $after = [];
        foreach ($changed as $field) {
            $before[$field] = $model->getOriginal($field);
            $after[$field] = $model->getAttribute($field);
        }

        $event = 'updated';
        if (in_array('deleted_at', $changed, true)) {
            $event = $model->getAttribute('deleted_at') === null ? 'restored' : 'trashed';
        }

        ActivityLog::record($this->module, $event, $model, $this->labelOf($model), ActivityLog::diff($before, $after));
    }

    /** A soft delete moves the model to the trash. */
    public function deleted(Model $model): void
    {
        // A permanent delete fires this too; forceDeleted() records it.
        if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
            return;
        }

        ActivityLog::record($this->module, method_exists($model, 'trashed') ? 'trashed' : 'deleted', $model, $this->labelOf($model));
    }

    public function forceDeleted(Model $model): void
    {
        ActivityLog::record($this->module, 'deleted', $model, $this->labelOf($model));
    }

    private function labelOf(Model $model): string
    {
        $value = $model->getAttribute($this->label);

        return is_scalar($value) && (string) $value !== '' ? (string) $value : '#'.$model->getKey();
    }
}
