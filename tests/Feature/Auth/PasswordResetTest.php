<?php

use App\Core\Auth\Notifications\PasswordChangedNotification;
use App\Core\Auth\Notifications\ResetPasswordNotification;
use App\Core\Auth\Support\AuthActivity;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

beforeEach(fn () => Notification::fake());

const NEW_PASSWORD = 'a-much-better-passphrase';

function requestResetToken(User $user): string
{
    browser()->json('POST', '/admin/forgot-password', ['email' => $user->email])->assertOk();

    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use (&$token) {
        $token = $n->token;

        return true;
    });

    return (string) $token;
}

/**
 * @return TestResponse<Response>
 */
function resetPassword(string $email, string $token, string $password = NEW_PASSWORD)
{
    return browser()->json('POST', '/admin/reset-password', [
        'email' => $email,
        'token' => $token,
        'password' => $password,
        'password_confirmation' => $password,
    ]);
}

it('answers "forgot password" the same way for known and unknown emails', function () {
    $user = User::factory()->create();

    $known = browser()->json('POST', '/admin/forgot-password', ['email' => $user->email])->assertOk();
    $unknown = browser()->json('POST', '/admin/forgot-password', ['email' => 'nobody@example.com'])->assertOk();

    expect($unknown->json())->toBe($known->json());
    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    Notification::assertCount(1);
});

it('queues the reset email and links to the admin', function () {
    $user = User::factory()->create();
    $token = requestResetToken($user);

    expect(new ResetPasswordNotification($token))->toBeInstanceOf(ShouldQueue::class);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use ($user, $token) {
        return str_contains($n->toMail($user)->actionUrl, '/admin/reset-password?token='.$token);
    });
});

it('resets the password, ends other sessions and notifies the owner', function () {
    $user = User::factory()->create(['password_changed_at' => now()->subYear()]);
    DB::table('sessions')->insert([
        ['id' => 'other-session-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'someone-else', 'user_id' => $user->id + 1, 'payload' => '', 'last_activity' => time()],
    ]);
    config(['session.driver' => 'database']);
    $token = requestResetToken($user);
    $rememberBefore = $user->fresh()?->getRememberToken();

    resetPassword($user->email, $token)->assertOk();

    $user->refresh();
    expect(Hash::check(NEW_PASSWORD, $user->password))->toBeTrue()
        ->and($user->password_changed_at?->isToday())->toBeTrue()
        ->and($user->getRememberToken())->not->toBe($rememberBefore)
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('id', 'someone-else')->exists())->toBeTrue()
        ->and(Activity::query()->where('event', AuthActivity::PASSWORD_RESET)->count())->toBe(1);

    Notification::assertSentTo($user, PasswordChangedNotification::class);

    browser()->login($user->email, NEW_PASSWORD)->assertOk();
});

it('accepts a reset token only once', function () {
    $user = User::factory()->create();
    $token = requestResetToken($user);

    resetPassword($user->email, $token)->assertOk();
    resetPassword($user->email, $token, 'yet-another-passphrase')
        ->assertStatus(422)
        ->assertJsonValidationErrors('token');
});

it('rejects a reset token after 60 minutes', function () {
    $user = User::factory()->create();
    $token = requestResetToken($user);

    $this->travel(61)->minutes();

    resetPassword($user->email, $token)->assertStatus(422)->assertJsonValidationErrors('token');
    expect(Hash::check(UserFactory::PASSWORD, $user->refresh()->password))->toBeTrue();
});

it('gives the same error for an unknown email as for a bad token', function () {
    $user = User::factory()->create();

    $badToken = resetPassword($user->email, 'not-a-real-token');
    $unknown = resetPassword('nobody@example.com', 'not-a-real-token');

    expect($badToken->status())->toBe(422)
        ->and($unknown->json())->toBe($badToken->json());
});

it('applies the password policy on reset', function (string $password) {
    $user = User::factory()->create();
    $token = requestResetToken($user);

    resetPassword($user->email, $token, $password)->assertStatus(422)->assertJsonValidationErrors('password');
})->with([
    '11 characters' => 'abcdefghijk',
    'over 72 bytes' => str_repeat('س', 37),
    'common password' => 'Password1234',
]);

it('throttles reset requests', function () {
    foreach (range(1, 5) as $i) {
        browser()->json('POST', '/admin/forgot-password', ['email' => "user{$i}@example.com"])->assertOk();
    }

    browser()->json('POST', '/admin/forgot-password', ['email' => 'user6@example.com'])->assertStatus(429);
});
