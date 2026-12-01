<?php

use App\Core\Users\Actions\SeedDefaultRoles;
use App\Models\User;
use Database\Factories\UserFactory;
use Tests\Support\Browser;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * A session-aware test client (see Tests\Support\Browser). Use inside Feature tests.
 */
function browser(): Browser
{
    return new Browser(test());
}

/**
 * Creates Super Admin, Admin, Editor and Author with their default permissions.
 */
function seedRoles(): void
{
    app(SeedDefaultRoles::class)->handle();
}

/**
 * A user holding one of the seeded roles (call seedRoles() first).
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

/**
 * A browser signed in as the user, with the password already confirmed unless told otherwise
 * (changes to users and roles need a recent confirmation).
 */
function signedIn(User $user, bool $confirmed = true): Browser
{
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    if ($confirmed) {
        $browser->json('POST', '/admin/confirm-password', ['password' => UserFactory::PASSWORD])->assertNoContent();
    }

    return $browser;
}
