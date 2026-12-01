<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/**
 * Ends a user's other sessions, for example after a password reset or a change of roles
 * (docs/07: the session is renewed on privilege change).
 *
 * With the database session driver the user's sessions are deleted. With other drivers the
 * `auth.session` password-hash check signs them out after a password change; role changes are
 * read from the database on every request, so they apply immediately anyway.
 */
final class UserSessions
{
    public function __construct(private readonly ConnectionInterface $database) {}

    public function end(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $this->database->table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
