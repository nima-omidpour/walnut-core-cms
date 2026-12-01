<?php

use App\Core\Auth\Notifications\LoginCooldownNotification;
use App\Core\Auth\Support\AuthActivity;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(fn () => Notification::fake());

function failLogins(string $login, int $times): void
{
    for ($i = 0; $i < $times; $i++) {
        browser()->login($login, 'wrong-password-'.$i)->assertStatus(422);
    }
}

it('throttles an account after 5 attempts in a minute, then lets it try again', function () {
    $user = User::factory()->create();
    failLogins($user->email, 5);

    browser()->login($user->email, UserFactory::PASSWORD)
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('code', 'too_many_requests');

    $this->travel(61)->seconds();

    browser()->login($user->email, UserFactory::PASSWORD)->assertOk();
});

it('throttles unknown accounts exactly like real ones', function () {
    $user = User::factory()->create();
    failLogins($user->email, 5);
    $real = browser()->login($user->email, 'x-wrong-password');

    $this->travel(61)->seconds();
    failLogins('nobody@example.com', 5);
    $unknown = browser()->login('nobody@example.com', 'x-wrong-password');

    expect($unknown->status())->toBe(429)->and($real->status())->toBe(429)
        ->and($unknown->json())->toBe($real->json());
});

it('throttles one IP after 5 failures across different accounts', function () {
    foreach (range(1, 5) as $i) {
        browser()->login("user{$i}@example.com", 'wrong-password')->assertStatus(422);
    }

    browser()->login('user6@example.com', 'wrong-password')->assertStatus(429);
});

it('starts a 15 minute cooldown after 10 failures, emails the owner, and never locks for good', function () {
    $user = User::factory()->create();

    failLogins($user->email, 5);
    $this->travel(61)->seconds();
    failLogins($user->email, 5);

    Notification::assertSentToTimes($user, LoginCooldownNotification::class, 1);
    expect(Activity::query()->where('event', AuthActivity::LOGIN_COOLDOWN)->count())->toBe(1);

    // The per-minute limit has passed, but the cooldown still applies, even to the right password.
    $this->travel(61)->seconds();
    $response = browser()->login($user->email, UserFactory::PASSWORD)->assertStatus(429);
    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(60);

    // Recovery: after the cooldown the right password works again.
    $this->travel(15)->minutes();
    browser()->login($user->email, UserFactory::PASSWORD)->assertOk();
});

it('does not email anyone when an unknown account hits the cooldown', function () {
    failLogins('nobody@example.com', 5);
    $this->travel(61)->seconds();
    failLogins('nobody@example.com', 5);

    Notification::assertNothingSent();
    browser()->login('nobody@example.com', 'whatever-password')->assertStatus(429);
});

it('forgets earlier failures after a successful login', function () {
    $user = User::factory()->create();

    failLogins($user->email, 4);
    browser()->login($user->email, UserFactory::PASSWORD)->assertOk();
    $this->travel(61)->seconds();
    failLogins($user->email, 4);
    $this->travel(61)->seconds();
    failLogins($user->email, 4);

    // 12 failures in total, but never 10 since the last success: no cooldown.
    Notification::assertNothingSent();
    browser()->login($user->email, UserFactory::PASSWORD)->assertOk();
});
