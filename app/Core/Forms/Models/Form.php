<?php

declare(strict_types=1);

namespace App\Core\Forms\Models;

use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Support\FormRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A public form: built in the admin, or declared in code by a module (then `key` is set and the
 * registry's fields win over the stored copy).
 *
 * @property int $id
 * @property string|null $key
 * @property string $name
 * @property array<int, array<string, mixed>> $fields
 * @property array<string, mixed>|null $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $submissions_count
 * @property int|null $unread_count
 */
final class Form extends Model
{
    protected $fillable = ['key', 'name', 'fields', 'settings'];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'settings' => 'array',
        ];
    }

    /** @return HasMany<FormSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function isRegistered(): bool
    {
        return $this->key !== null;
    }

    /** False for a module's form while the module is off: its answers stay, nothing new arrives. */
    public function isAvailable(): bool
    {
        return $this->key === null || app(FormRegistry::class)->find($this->key) !== null;
    }

    /** @return list<FormFieldData> */
    public function definitionFields(): array
    {
        if ($this->key !== null) {
            $registered = app(FormRegistry::class)->find($this->key);
            if ($registered !== null) {
                return $registered->fields;
            }
        }

        return array_values(array_map(FormFieldData::fromStored(...), $this->fields));
    }

    public function submitLabel(): string
    {
        return $this->setting('submit_label') ?? __('Send');
    }

    public function successMessage(): string
    {
        $declared = $this->key === null ? null : app(FormRegistry::class)->find($this->key)?->successMessage;

        return $this->setting('success_message') ?? $declared ?? __('Thank you. Your message has been sent.');
    }

    /** On unless an editor turned it off: every public form asks the security question. */
    public function captchaEnabled(): bool
    {
        return ($this->settings['captcha'] ?? true) !== false;
    }

    /** @return list<string> */
    public function notifyEmails(): array
    {
        $emails = $this->settings['notify'] ?? [];

        return is_array($emails) ? array_values(array_filter($emails, 'is_string')) : [];
    }

    private function setting(string $key): ?string
    {
        $value = $this->settings[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
