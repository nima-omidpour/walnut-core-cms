<?php

declare(strict_types=1);

namespace App\Core\Security\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Throwable;

/**
 * Keeps secrets out of the application log (docs/07 "Logs", task 2.5). Before a record is
 * written, every context and extra value whose key names a secret (password, token, secret,
 * API key, authorization, cookie, session, 2FA code, recovery code, private key) becomes
 * `[redacted]`, at any depth, and bearer tokens or `password=` style pairs in the message are
 * cut out. An exception is written out here, in the form Monolog would give it, so that its message
 * (a failed query quotes the values it was given) goes through the same filter. It is a safety net: code should not log secrets in the first place, and parameters
 * that carry them are marked `#[\SensitiveParameter]` so they never appear in stack traces.
 */
final class RedactSensitiveData implements ProcessorInterface
{
    public const MASK = '[redacted]';

    private const SENSITIVE_KEY = '/pass(word|wd|phrase)?|secret|token|api[_-]?key|auth(orization)?$|cookie|session|otp|two[_-]?factor|2fa|recovery|private[_-]?key|credential|signature|xsrf|csrf/i';

    private const MAX_DEPTH = 8;

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::redactText($record->message),
            context: self::redact($record->context),
            extra: self::redact($record->extra),
        );
    }

    /**
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    public static function redact(array $values, int $depth = 0): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY, $key) === 1 && $value !== null && $value !== '') {
                $values[$key] = self::MASK;
            } elseif (is_array($value) && $depth < self::MAX_DEPTH) {
                $values[$key] = self::redact($value, $depth + 1);
            } elseif (is_string($value)) {
                $values[$key] = self::redactText($value);
            } elseif ($value instanceof Throwable) {
                $values[$key] = self::redactText(self::describe($value));
            }
        }

        return $values;
    }

    /** An exception and those before it, as Monolog's LineFormatter writes them. */
    private static function describe(Throwable $e): string
    {
        $parts = [];
        for ($depth = 0; $e !== null && $depth < self::MAX_DEPTH; $depth++, $e = $e->getPrevious()) {
            $parts[] = sprintf(
                "[object] (%s(code: %s): %s at %s:%d)\n[stacktrace]\n%s\n",
                $e::class,
                $e->getCode(),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString(),
            );
        }

        return implode("\n[previous exception] ", $parts);
    }

    public static function redactText(string $text): string
    {
        return (string) preg_replace(
            [
                '/\b(Bearer|Basic)\s+[A-Za-z0-9._~+\/=-]{8,}/i',
                '/\b((?:pass(?:word)?|secret|token|api[_-]?key|access[_-]?key|signature|otp)=)[^&\s"\']+/i',
                '/("(?:pass(?:word)?|secret|token|api[_-]?key|otp)"\s*:\s*)"(?:[^"\\\\]|\\\\.)*"/i',
                // Password hashes, application keys and encrypted values (a failed query quotes them).
                '/\$(?:2[aby]|argon2i|argon2id)\$[A-Za-z0-9.\/$,=+]{20,}/',
                '/\bbase64:[A-Za-z0-9+\/]{40,}={0,2}/',
                '/\beyJpdiI6[A-Za-z0-9+\/=]{20,}/',
            ],
            ['$1 '.self::MASK, '$1'.self::MASK, '$1"'.self::MASK.'"', self::MASK, self::MASK, self::MASK],
            $text,
        );
    }
}
