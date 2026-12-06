<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Api\Exceptions\EditConflict;
use App\Core\Api\Support\OptimisticLock;
use App\Core\Auth\Notifications\PasswordChangedNotification;
use App\Core\Auth\Support\UserSessions;
use App\Core\Users\Exceptions\LastSuperAdmin;
use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\DefaultRoles;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates a user. Only the given fields change.
 *
 * - The actor cannot edit a user above their own level, assign roles they could not grant, or
 *   change their own roles or status.
 * - The last active Super Admin cannot lose the role or be deactivated.
 * - Changing roles, status or the password ends the user's sessions; a changed password also
 *   emails the owner.
 */
final class UpdateUser
{
    public function __construct(
        private readonly PrivilegeGuard $guard,
        private readonly UserSessions $sessions,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name?: string, email?: string, mobile?: string|null, locale?: string, password?: string, is_active?: bool, roles?: list<int>, updated_at?: string|null}  $data  validated input
     *
     * @throws EditConflict when updated_at is given and the user changed since
     * @throws PrivilegeEscalation
     * @throws LastSuperAdmin
     */
    public function handle(User $actor, User $target, array $data): User
    {
        $this->guard->assertMayManageUser($actor, $target);

        $roles = Role::query()->whereIn('id', $data['roles'] ?? [])->get();
        $rolesChange = array_key_exists('roles', $data) && $this->rolesDiffer($target, $roles->modelKeys());
        $statusChange = isset($data['is_active']) && $data['is_active'] !== $target->is_active;

        if ($actor->is($target) && ($rolesChange || $statusChange)) {
            throw PrivilegeEscalation::ownAccess();
        }

        if ($rolesChange) {
            $this->guard->assertMayAssignRoles($actor, $roles->filter(
                fn (Role $role): bool => ! $target->roles->contains('id', $role->id),
            ));

            if ($this->guard->isSuperAdmin($target) && ! $roles->contains('name', DefaultRoles::SUPER_ADMIN)) {
                $this->guard->assertNotLastSuperAdmin($target);
            }
        }

        if ($statusChange && $data['is_active'] === false) {
            $this->guard->assertNotLastSuperAdmin($target);
        }

        $passwordChange = isset($data['password']);

        $this->database->transaction(function () use ($actor, $target, $data, $roles, $rolesChange, $passwordChange): void {
            // Refuse to overwrite a save that happened after the client loaded the user (409).
            OptimisticLock::check(
                User::query()->lockForUpdate()->findOrFail($target->id),
                $data['updated_at'] ?? null,
            );

            $attributes = array_intersect_key($data, array_flip(['name', 'email', 'mobile', 'locale', 'is_active']));
            if ($passwordChange) {
                $attributes['password'] = $data['password'];
                $attributes['password_changed_at'] = now();
            }

            $target->forceFill($attributes)->save();

            if ($rolesChange) {
                // The activity log shows which roles the user gained or lost (task 2.6).
                $before = $target->roles()->pluck('name')->sort()->values()->all();
                $target->syncRoles($roles);
                $after = $target->roles()->pluck('name')->sort()->values()->all();

                $changes = ActivityLog::diff(['roles' => $before], ['roles' => $after]);
                if ($changes !== []) {
                    ActivityLog::record(ActivityLog::USERS, 'roles_changed', $target, $target->name, $changes, $actor);
                }
            }

            // Only the fact is logged, never the password (docs/07).
            if ($passwordChange) {
                ActivityLog::record(ActivityLog::USERS, 'password_changed', $target, $target->name, [], $actor);
            }
        });

        if ($rolesChange || $statusChange || $passwordChange) {
            $this->sessions->end($target);
        }

        if ($passwordChange) {
            $target->notify(new PasswordChangedNotification);
        }

        return $target->refresh();
    }

    /**
     * @param  list<int|string>  $newRoleIds
     */
    private function rolesDiffer(User $target, array $newRoleIds): bool
    {
        $current = $target->roles()->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $new = array_values(array_unique(array_map('intval', $newRoleIds)));
        sort($new);

        return $current !== $new;
    }
}
