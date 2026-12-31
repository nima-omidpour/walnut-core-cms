<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Models\User;

/**
 * Saves the language a signed-in user chose for themselves: the admin's, and that of the emails
 * they get (User::preferredLocale). The activity log records it like any change of a user.
 */
final class ChangeOwnLanguage
{
    /**
     * @param  'fa'|'en'  $locale
     */
    public function handle(User $user, string $locale): User
    {
        $user->forceFill(['locale' => $locale])->save();

        return $user;
    }
}
