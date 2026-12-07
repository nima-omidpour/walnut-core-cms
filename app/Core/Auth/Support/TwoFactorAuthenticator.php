<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Core\I18n\Digits;
use App\Core\Themes\SiteDetails;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP (RFC 6238) and recovery codes for two-factor authentication (task 3.6, ADR 0015).
 * Codes come from any authenticator app; nothing here calls a foreign service.
 *
 * - A code is accepted once only: the time step it belongs to is stored, and only a later
 *   step is accepted next time (no replay within its 30-second window).
 * - Recovery codes work once each and are removed when used.
 */
final class TwoFactorAuthenticator
{
    /** Letters and digits that cannot be misread for each other (no 0/o, 1/l/i). */
    private const RECOVERY_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public function __construct(
        private readonly Google2FA $totp,
        private readonly SiteDetails $site,
    ) {}

    public function generateSecret(): string
    {
        // 32 base32 characters: 160 bits, the size RFC 4226 recommends for HMAC-SHA1.
        return $this->totp->generateSecretKey(32);
    }

    /**
     * The otpauth:// address an authenticator app reads from the QR code.
     */
    public function otpauthUrl(User $user, #[\SensitiveParameter] string $secret): string
    {
        $issuer = str_replace(':', '', $this->site->get()['name']);

        return $this->totp->getQRCodeUrl($issuer !== '' ? $issuer : 'Walnut', $user->email, $secret);
    }

    /**
     * The QR code as an SVG data URI, drawn on the server (no foreign QR service), shown in an
     * <img> so it is never inserted into the page as markup.
     */
    public function qrCodeDataUri(#[\SensitiveParameter] string $url): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($url));
    }

    /**
     * The time step a code belongs to, if it is valid now (within the allowed drift) and newer
     * than $after. Does not record anything: see recordStep().
     */
    public function matchingStep(#[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $code, ?int $after): ?int
    {
        $code = self::normalizeCode($code);

        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return null;
        }

        $now = (int) $this->totp->getTimestamp();
        $window = (int) config('walnut.auth.two_factor.window', 1);

        for ($step = $now - $window; $step <= $now + $window; $step++) {
            if ($after !== null && $step <= $after) {
                continue;
            }

            if (hash_equals($this->totp->oathTotp($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Checks a code against the user's confirmed secret and marks its time step as used. The
     * write only succeeds if no request recorded this or a later step first, so two requests
     * racing with the same code cannot both pass.
     */
    public function verify(User $user, #[\SensitiveParameter] string $code): bool
    {
        $secret = $user->two_factor_secret;

        if ($secret === null) {
            return false;
        }

        $step = $this->matchingStep($secret, $code, $user->two_factor_last_used_step);

        return $step !== null && $this->recordStep($user, $step);
    }

    /**
     * Stores the step of an accepted code; false when a request already used it (a replay).
     */
    public function recordStep(User $user, int $step): bool
    {
        $updated = User::query()
            ->whereKey($user->getKey())
            ->where(fn ($query) => $query
                ->whereNull('two_factor_last_used_step')
                ->orWhere('two_factor_last_used_step', '<', $step))
            ->toBase()
            ->update(['two_factor_last_used_step' => $step]);

        if ($updated === 1) {
            $user->setRawAttributes([...$user->getAttributes(), 'two_factor_last_used_step' => $step], true);
        }

        return $updated === 1;
    }

    /**
     * Uses one recovery code: removes it if it is one of the user's unused codes. The row is
     * locked while it changes, so a code cannot be used twice by two requests at once.
     *
     * @return int|null the number of codes left, or null when the code is not valid
     */
    public function useRecoveryCode(User $user, #[\SensitiveParameter] string $code): ?int
    {
        $code = self::normalizeRecoveryCode($code);

        if ($code === '') {
            return null;
        }

        return $user->getConnection()->transaction(function () use ($user, $code): ?int {
            /** @var User $locked */
            $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $codes = $locked->two_factor_recovery_codes ?? [];
            $match = null;

            // Compare against every code so the time taken does not depend on which one matched.
            foreach ($codes as $index => $candidate) {
                if (hash_equals(self::normalizeRecoveryCode($candidate), $code)) {
                    $match = $index;
                }
            }

            if ($match === null) {
                return null;
            }

            unset($codes[$match]);
            $locked->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
            $user->setRawAttributes($locked->getAttributes(), true);

            return count($codes);
        });
    }

    /**
     * @return list<string> new recovery codes, e.g. "k7m2p-x9qrt"
     */
    public function generateRecoveryCodes(): array
    {
        $count = (int) config('walnut.auth.two_factor.recovery_codes', 8);
        $codes = [];

        while (count($codes) < $count) {
            $code = $this->randomChunk(5).'-'.$this->randomChunk(5);
            $codes[$code] = $code;
        }

        return array_values($codes);
    }

    /**
     * Persian and Arabic digits become Latin; spaces and dashes are dropped.
     */
    public static function normalizeCode(#[\SensitiveParameter] string $code): string
    {
        return (string) preg_replace('/[\s\-]/u', '', Digits::toLatin($code));
    }

    public static function normalizeRecoveryCode(#[\SensitiveParameter] string $code): string
    {
        return Str::lower((string) preg_replace('/[^a-zA-Z0-9]/', '', Digits::toLatin($code)));
    }

    private function randomChunk(int $length): string
    {
        $chunk = '';
        $last = strlen(self::RECOVERY_ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $chunk .= self::RECOVERY_ALPHABET[random_int(0, $last)];
        }

        return $chunk;
    }
}
