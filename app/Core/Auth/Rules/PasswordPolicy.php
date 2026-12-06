<?php

declare(strict_types=1);

namespace App\Core\Auth\Rules;

use App\Core\Auth\Support\CommonPasswords;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Password policy from docs/07:
 * - at least 12 characters, no composition rules;
 * - not in the bundled common-password list;
 * - under bcrypt, at most 72 bytes. bcrypt ignores everything after byte 72 and a Persian
 *   character takes 2 bytes in UTF-8, so longer passwords are rejected, never truncated.
 */
final class PasswordPolicy implements ValidationRule
{
    public const MIN_LENGTH = 12;

    public const BCRYPT_MAX_BYTES = 72;

    public function validate(string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('The password must be text.'));

            return;
        }

        if (mb_strlen($value) < self::MIN_LENGTH) {
            $fail(__('The password must be at least :min characters.', ['min' => self::MIN_LENGTH]));

            return;
        }

        if (config('hashing.driver') === 'bcrypt' && strlen($value) > self::BCRYPT_MAX_BYTES) {
            $fail(__('The password is too long. Use at most :max bytes (about 36 Persian or 72 English characters).', [
                'max' => self::BCRYPT_MAX_BYTES,
            ]));

            return;
        }

        if (CommonPasswords::contains($value)) {
            $fail(__('This password is too common. Choose a less predictable one.'));
        }
    }
}
