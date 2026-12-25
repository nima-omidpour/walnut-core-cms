<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Runs one status action on many entries. Each entry is checked against the policy on its
 * own and changed in its own transaction, so an editor can trash a mix of their own and
 * others' entries and get a clear report of what happened to each, instead of all or nothing.
 */
final class ApplyBulkEntryAction
{
    /** action => [policy ability, action class] */
    public const ACTIONS = [
        'publish' => ['publish', PublishEntry::class],
        'unpublish' => ['publish', UnpublishEntry::class],
        'submit' => ['update', SubmitEntryForReview::class],
        'trash' => ['delete', TrashEntry::class],
        'restore' => ['restore', RestoreEntry::class],
    ];

    /**
     * @param  key-of<self::ACTIONS>  $action
     * @param  list<int>  $ids
     * @return array{succeeded: list<int>, failed: list<array{id: int, code: string, message: string}>}
     */
    public function handle(User $actor, string $action, array $ids): array
    {
        [$ability, $class] = self::ACTIONS[$action];
        /** @var PublishEntry|UnpublishEntry|SubmitEntryForReview|TrashEntry|RestoreEntry $runner */
        $runner = app($class);
        $gate = Gate::forUser($actor);

        $entries = Entry::withTrashed()->whereKey($ids)->get()->keyBy('id');
        $succeeded = [];
        $failed = [];

        foreach ($ids as $id) {
            $entry = $entries->get($id);

            if ($entry === null) {
                $failed[] = ['id' => $id, 'code' => 'not_found', 'message' => __('This entry does not exist.')];

                continue;
            }
            if (! $gate->allows($ability, $entry)) {
                $failed[] = ['id' => $id, 'code' => 'forbidden', 'message' => __('You may not do this to this entry.')];

                continue;
            }

            try {
                $runner instanceof RestoreEntry ? $runner->handle($entry, $actor) : $runner->handle($entry);
                $succeeded[] = $id;
            } catch (InvalidEntryTransition $e) {
                $failed[] = ['id' => $id, 'code' => 'invalid_transition', 'message' => $e->getMessage()];
            } catch (ValidationException $e) {
                // Publishing an entry whose required custom fields are empty (task 3.2).
                $failed[] = ['id' => $id, 'code' => 'incomplete', 'message' => $e->validator->errors()->first()];
            }
        }

        return ['succeeded' => $succeeded, 'failed' => $failed];
    }
}
