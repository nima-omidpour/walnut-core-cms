<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

/**
 * A signed "this form was drawn at" time, sent back with it. It replaces the CSRF token, which
 * cannot be on a cached page (docs/07): a request must carry a stamp this site made for this form,
 * and one sent faster than a person can type is refused.
 *
 * The stamp has no end date: a page may sit in the guest cache or a visitor's tab for days.
 */
final class FormStamp
{
    public const VALID = 'valid';

    public const TOO_FAST = 'too_fast';

    public const INVALID = 'invalid';

    public static function make(int $formId): string
    {
        $time = now()->getTimestamp();

        return $time.'.'.self::sign($formId, $time);
    }

    /** @return self::VALID|self::TOO_FAST|self::INVALID */
    public static function check(mixed $stamp, int $formId): string
    {
        if (! is_string($stamp) || preg_match('/^(\d{1,12})\.([a-f0-9]{64})$/', $stamp, $parts) !== 1) {
            return self::INVALID;
        }

        $time = (int) $parts[1];
        if (! hash_equals(self::sign($formId, $time), $parts[2])) {
            return self::INVALID;
        }

        return now()->getTimestamp() - $time < (int) config('walnut.forms.min_seconds', 3) ? self::TOO_FAST : self::VALID;
    }

    private static function sign(int $formId, int $time): string
    {
        return hash_hmac('sha256', "form|{$formId}|{$time}", (string) config('app.key'));
    }
}
