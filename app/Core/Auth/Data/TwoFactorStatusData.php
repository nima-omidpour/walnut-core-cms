<?php

declare(strict_types=1);

namespace App\Core\Auth\Data;

use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The signed-in user's two-factor state. `required` and not `enabled` means the admin only
 * offers the setup screen until it is done (the API answers 403 two_factor_setup_required).
 */
#[TypeScript]
final class TwoFactorStatusData extends Data
{
    public function __construct(
        public bool $enabled,
        public bool $required,
        public int $recovery_codes_left,
    ) {}

    public static function fromUser(User $user): self
    {
        $enabled = $user->hasTwoFactorEnabled();

        return new self(
            enabled: $enabled,
            required: $user->requiresTwoFactor(),
            recovery_codes_left: $enabled ? count($user->two_factor_recovery_codes ?? []) : 0,
        );
    }
}
