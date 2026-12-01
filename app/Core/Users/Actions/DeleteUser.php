<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Auth\Support\UserSessions;
use App\Core\Users\Exceptions\LastSuperAdmin;
use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;

/**
 * Deletes a user and ends their sessions. Nobody can delete themselves or a user above their
 * own level, and the last active Super Admin cannot be deleted.
 */
final class DeleteUser
{
    public function __construct(
        private readonly PrivilegeGuard $guard,
        private readonly UserSessions $sessions,
    ) {}

    /**
     * @throws PrivilegeEscalation
     * @throws LastSuperAdmin
     */
    public function handle(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw PrivilegeEscalation::ownAccess();
        }

        $this->guard->assertMayManageUser($actor, $target);
        $this->guard->assertNotLastSuperAdmin($target);

        $this->sessions->end($target);
        $target->delete();
    }
}
