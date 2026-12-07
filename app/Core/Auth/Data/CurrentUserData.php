<?php

declare(strict_types=1);

namespace App\Core\Auth\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The signed-in user as returned by login and /me, with every permission they pass.
 */
#[TypeScript]
final class CurrentUserData extends Data
{
    /**
     * @param  list<string>  $roles  role names, highest level first
     * @param  list<string>  $permissions
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $mobile,
        public string $locale,
        public array $roles,
        public array $permissions,
        public TwoFactorStatusData $two_factor,
    ) {}
}
