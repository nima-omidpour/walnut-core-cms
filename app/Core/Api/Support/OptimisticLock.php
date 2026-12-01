<?php

declare(strict_types=1);

namespace App\Core\Api\Support;

use App\Core\Api\Exceptions\EditConflict;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Optimistic locking for admin edits (docs/04): the client sends back the `updated_at` it
 * loaded; if the record changed since, the save is refused with 409 instead of silently
 * overwriting someone else's work.
 *
 * Call it inside the save transaction on a row read with lockForUpdate(), so two saves cannot
 * both pass the check.
 */
final class OptimisticLock
{
    /**
     * @param  string|DateTimeInterface|null  $expected  the updated_at the client saw; null skips the check
     *
     * @throws EditConflict
     */
    public static function check(Model $model, string|DateTimeInterface|null $expected): void
    {
        if ($expected === null || $expected === '') {
            return;
        }

        $current = $model->getAttribute($model->getUpdatedAtColumn());
        $currentTimestamp = $current instanceof DateTimeInterface ? $current->getTimestamp() : null;

        try {
            $expectedTimestamp = Carbon::parse($expected)->getTimestamp();
        } catch (Throwable) {
            $expectedTimestamp = null;
        }

        if ($currentTimestamp === null || $expectedTimestamp !== $currentTimestamp) {
            throw new EditConflict($current instanceof DateTimeInterface ? Carbon::instance($current)->toIso8601String() : null);
        }
    }
}
