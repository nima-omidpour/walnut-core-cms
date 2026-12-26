<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

use App\Core\I18n\Digits;
use App\Core\PageCache\FreshText;
use App\Core\PageCache\PageCacheTags;
use App\Core\Site\Support\PublicFormat;
use Illuminate\Support\Facades\Cache;

/**
 * A small question ("۷ + ۳") a person answers and a script has to bother to read. It needs no
 * session and no foreign service (docs/07): the question travels as a signed token that holds the
 * answer's signature, not the answer, so a cached page can carry it.
 *
 * A token lives a few days (a page may sit in the guest cache) and works once: the first answer
 * to it, right or wrong, uses it up. Visitors who get the same cached page each get a token of
 * their own for its question (freshText).
 */
final class FormCaptcha implements FreshText
{
    /** The signed token, a hidden field. */
    public const TOKEN = '_captcha';

    /** What the visitor types. */
    public const ANSWER = '_answer';

    /**
     * @return array{expression: string, token: string}
     */
    public static function make(int $formId): array
    {
        $first = random_int(2, 9);
        $second = random_int(1, 9);
        // Take-away questions never go below zero.
        $plus = random_int(0, 1) === 0 || $second >= $first;

        $answer = $plus ? $first + $second : $first - $second;
        $token = self::token($formId, $answer);

        app(PageCacheTags::class)->refresh($token, self::class, ['form' => $formId, 'answer' => $answer]);

        return [
            'expression' => PublicFormat::number($first).($plus ? ' + ' : ' − ').PublicFormat::number($second),
            'token' => $token,
        ];
    }

    /** Another token for the same question, for the next visitor of a cached page. */
    public static function freshText(array $data): string
    {
        return self::token((int) ($data['form'] ?? 0), (int) ($data['answer'] ?? 0));
    }

    public static function check(int $formId, mixed $token, mixed $answer): bool
    {
        if (! is_string($token) || preg_match('/^([1-9]\d{0,11})\.([a-f0-9]{16})\.([a-f0-9]{64})$/', $token, $parts) !== 1) {
            return false;
        }

        $expires = (int) $parts[1];
        $left = $expires - now()->getTimestamp();
        if ($left <= 0) {
            return false;
        }

        // One try per question; the record lasts as long as the token could.
        if (! Cache::add('form-captcha:'.hash('sha256', $parts[3]), 1, $left)) {
            return false;
        }

        // "۱۰", "١٠" and " 10 " are all ten.
        $typed = is_string($answer) ? trim(Digits::toLatin($answer)) : '';
        if (preg_match('/^\d{1,2}$/', $typed) !== 1) {
            return false;
        }

        return hash_equals(self::sign($formId, $expires, $parts[2], (int) $typed), $parts[3]);
    }

    private static function token(int $formId, int $answer): string
    {
        $expires = now()->getTimestamp() + self::lifetime();
        $nonce = bin2hex(random_bytes(8));

        return $expires.'.'.$nonce.'.'.self::sign($formId, $expires, $nonce, $answer);
    }

    private static function lifetime(): int
    {
        return max(60, (int) config('walnut.forms.captcha_seconds', 172800));
    }

    private static function sign(int $formId, int $expires, string $nonce, int $answer): string
    {
        return hash_hmac('sha256', "captcha|{$formId}|{$expires}|{$nonce}|{$answer}", (string) config('app.key'));
    }
}
