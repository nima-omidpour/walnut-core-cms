<?php

use App\Core\Auth\Rules\PasswordPolicy;
use Illuminate\Support\Facades\Validator;

function passwordPasses(string $password): bool
{
    return Validator::make(['password' => $password], ['password' => [new PasswordPolicy]])->passes();
}

it('rejects passwords shorter than 12 characters', function () {
    // "walnut-trees" is 12 characters; drop one and it is 11.
    expect(passwordPasses('walnut-tree'))->toBeFalse()
        ->and(passwordPasses('walnut-trees'))->toBeTrue();
});

it('counts characters, not bytes, for the minimum length', function () {
    // 12 Persian characters are 24 bytes and meet the 12-character minimum.
    expect(passwordPasses(str_repeat('س', 12)))->toBeTrue()
        ->and(passwordPasses(str_repeat('س', 11)))->toBeFalse();
});

it('rejects passwords longer than 72 bytes under bcrypt instead of truncating them', function () {
    expect(passwordPasses(str_repeat('س', 36)))->toBeTrue()   // exactly 72 bytes
        ->and(passwordPasses(str_repeat('س', 37)))->toBeFalse()  // 74 bytes
        ->and(passwordPasses(str_repeat('a', 73)))->toBeFalse();

    $errors = Validator::make(['password' => str_repeat('a', 73)], ['password' => [new PasswordPolicy]])->errors();
    expect($errors->first('password'))->toContain('72 bytes');
});

it('allows long passwords when the hasher is not bcrypt', function () {
    config(['hashing.driver' => 'argon2id']);

    expect(passwordPasses(str_repeat('a', 100)))->toBeTrue();
});

it('rejects common passwords regardless of case', function (string $password) {
    expect(passwordPasses($password))->toBeFalse();
})->with(['password1234', 'PASSWORD1234', '123456789012', 'passwordpassword']);

it('accepts an uncommon passphrase', function () {
    expect(passwordPasses('walnut-trees-by-the-river'))->toBeTrue();
});
