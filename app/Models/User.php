<?php

namespace App\Models;

use App\Core\Auth\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $mobile normalised Iranian mobile, e.g. 09121234567
 * @property string $locale
 * @property bool $is_active inactive users cannot sign in
 * @property string $password
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $last_login_at
 * @property string|null $last_login_ip
 * @property string|null $two_factor_secret TOTP secret (base32), encrypted at rest
 * @property list<string>|null $two_factor_recovery_codes unused recovery codes, encrypted at rest
 * @property Carbon|null $two_factor_confirmed_at null until the setup is confirmed with a code
 * @property int|null $two_factor_last_used_step time step of the last accepted code (no replay)
 */
#[Fillable(['name', 'email', 'mobile', 'locale', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_used_step'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_used_step' => 'integer',
        ];
    }

    /** Two-factor authentication is set up and confirmed (task 3.6). */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /** One of the user's roles requires two-factor authentication. */
    public function requiresTwoFactor(): bool
    {
        return $this->roles->contains(fn ($role): bool => (bool) $role->getAttribute('requires_two_factor'));
    }

    /** Emails to this person are written in the language they chose (fa or en). */
    public function preferredLocale(): ?string
    {
        return in_array($this->locale, ['fa', 'en'], true) ? $this->locale : null;
    }

    /**
     * The reset link points at the admin SPA and the email is queued.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
