<?php

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\Browser;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware(['web', 'auth', 'password.confirm'])
        ->post('/admin/test-sensitive-action', fn () => response()->json(['ok' => true]));
});

function confirmBrowser(): Browser
{
    $user = User::factory()->create();
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    return $browser;
}

it('answers 423 until the password is confirmed', function () {
    $browser = confirmBrowser();

    $browser->json('POST', '/admin/test-sensitive-action')
        ->assertStatus(423)
        ->assertJsonPath('code', 'password_confirmation_required');

    $browser->json('POST', '/admin/confirm-password', ['password' => UserFactory::PASSWORD])->assertNoContent();

    $browser->json('POST', '/admin/test-sensitive-action')->assertOk()->assertJsonPath('ok', true);
});

it('rejects a wrong password confirmation', function () {
    $browser = confirmBrowser();

    $browser->json('POST', '/admin/confirm-password', ['password' => 'not-my-password'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('password');

    $browser->json('POST', '/admin/test-sensitive-action')->assertStatus(423);
});

it('asks again 15 minutes after the last confirmation', function () {
    $browser = confirmBrowser();
    $browser->json('POST', '/admin/confirm-password', ['password' => UserFactory::PASSWORD])->assertNoContent();

    $this->travel(14)->minutes();
    $browser->json('POST', '/admin/test-sensitive-action')->assertOk();

    $this->travel(2)->minutes();
    $browser->json('POST', '/admin/test-sensitive-action')->assertStatus(423);
});

it('requires a signed-in user to confirm', function () {
    browser()->json('POST', '/admin/confirm-password', ['password' => 'anything'])->assertUnauthorized();
});
