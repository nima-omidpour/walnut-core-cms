<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates a user with roles. The actor can only assign roles at or below their own level whose
 * permissions they hold themselves.
 */
final class CreateUser
{
    public function __construct(
        private readonly PrivilegeGuard $guard,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name: string, email: string, mobile: string|null, locale: string, password: string, is_active: bool, roles: list<int>}  $data  validated input
     *
     * @throws PrivilegeEscalation
     */
    public function handle(User $actor, array $data): User
    {
        $roles = Role::query()->whereIn('id', $data['roles'])->get();
        $this->guard->assertMayAssignRoles($actor, $roles);

        return $this->database->transaction(function () use ($data, $roles): User {
            $user = new User;
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'locale' => $data['locale'],
                'is_active' => $data['is_active'],
                'password' => $data['password'],
                'password_changed_at' => now(),
            ])->save();

            $user->syncRoles($roles);

            return $user->refresh();
        });
    }
}
