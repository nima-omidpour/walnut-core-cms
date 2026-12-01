<?php

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Browser;

uses(RefreshDatabase::class);

function signedInBrowser(): Browser
{
    $user = User::factory()->create();
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    return $browser;
}

it('ends the session after 60 minutes without a request', function () {
    $browser = signedInBrowser();

    $this->travel(61)->minutes();

    $browser->json('GET', '/api/admin/v1/me')->assertUnauthorized();
});

it('keeps an active session alive past the idle timeout', function () {
    $browser = signedInBrowser();

    foreach (range(1, 3) as $step) {
        $this->travel(50)->minutes();
        $browser->json('GET', '/api/admin/v1/me')->assertOk();
    }
});

it('ends even an active session 12 hours after login', function () {
    $browser = signedInBrowser();

    // Active every 50 minutes for 11 h 40 min: still signed in.
    foreach (range(1, 14) as $step) {
        $this->travel(50)->minutes();
        $browser->json('GET', '/api/admin/v1/me')->assertOk();
    }

    $this->travel(21)->minutes();

    $browser->json('GET', '/api/admin/v1/me')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'session_expired');

    $browser->json('GET', '/api/admin/v1/me')->assertUnauthorized();
});

it('requires a CSRF token for login and logout', function () {
    $user = User::factory()->create();
    // CSRF checks are skipped while the environment is "testing"; switch it for this test.
    app()->instance('env', 'local');

    $browser = browser();
    $browser->json('POST', '/admin/login', ['login' => $user->email, 'password' => UserFactory::PASSWORD])
        ->assertStatus(419);

    $xsrf = $browser->json('GET', '/sanctum/csrf-cookie')->getCookie('XSRF-TOKEN', false)?->getValue();
    expect($xsrf)->not->toBeNull();

    $browser->json('POST', '/admin/login', ['login' => $user->email, 'password' => UserFactory::PASSWORD], [
        'X-XSRF-TOKEN' => (string) $xsrf,
    ])->assertOk();

    // The login regenerated the token, so the old one no longer works for logout.
    $browser->json('POST', '/admin/logout', [], ['X-XSRF-TOKEN' => (string) $xsrf])->assertStatus(419);
});
