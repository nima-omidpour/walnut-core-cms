<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

/**
 * What a person typed into the login field, normalised to an email address or an Iranian
 * mobile number (09xxxxxxxxx).
 */
final readonly class LoginIdentifier
{
    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    private const LATIN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * @param  'email'|'mobile'|'unknown'  $field  the users column to look up, or "unknown"
     *                                             when the input is neither format
     */
    private function __construct(
        public string $field,
        public string $value,
    ) {}

    public static function parse(string $input): self
    {
        $input = trim($input);

        if (str_contains($input, '@')) {
            return new self('email', mb_strtolower($input));
        }

        $mobile = self::normaliseMobile($input);

        return $mobile !== null
            ? new self('mobile', $mobile)
            : new self('unknown', mb_strtolower($input));
    }

    /**
     * Converts Persian/Arabic digits, removes separators and the +98 / 0098 / 98 prefix.
     * Returns 09xxxxxxxxx, or null when the input is not an Iranian mobile number.
     */
    public static function normaliseMobile(string $input): ?string
    {
        $digits = str_replace(
            [...self::PERSIAN_DIGITS, ...self::ARABIC_DIGITS],
            [...self::LATIN_DIGITS, ...self::LATIN_DIGITS],
            $input,
        );
        $digits = (string) preg_replace('/[\s\-().]/u', '', $digits);

        if (preg_match('/^(?:\+98|0098|98)(9\d{9})$/', $digits, $matches) === 1) {
            return '0'.$matches[1];
        }

        return preg_match('/^09\d{9}$/', $digits) === 1 ? $digits : null;
    }

    /**
     * Stable key for rate limiting. Hashed so logs and cache keys never hold the raw value.
     */
    public function throttleKey(): string
    {
        return hash('sha256', $this->field.'|'.$this->value);
    }
}
