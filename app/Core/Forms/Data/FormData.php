<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use App\Core\Forms\Models\Form;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A form as the admin sees it. A `registered` one comes from a module: its fields are fixed in
 * code and only its settings change. It is not `available` while the module is off.
 */
#[TypeScript]
final class FormData extends Data
{
    /** @param  list<FormFieldData>  $fields */
    public function __construct(
        public int $id,
        public ?string $key,
        public string $name,
        public bool $registered,
        public bool $available,
        public array $fields,
        public FormSettingsData $settings,
        public int $submissions_count,
        public int $unread_count,
        public ?string $updated_at,
    ) {}

    public static function fromModel(Form $form): self
    {
        $settings = $form->settings ?? [];

        return new self(
            id: $form->id,
            key: $form->key,
            name: $form->name,
            registered: $form->isRegistered(),
            available: $form->isAvailable(),
            fields: $form->definitionFields(),
            settings: new FormSettingsData(
                submit_label: is_string($settings['submit_label'] ?? null) ? $settings['submit_label'] : null,
                success_message: is_string($settings['success_message'] ?? null) ? $settings['success_message'] : null,
                notify: $form->notifyEmails(),
                captcha: $form->captchaEnabled(),
            ),
            submissions_count: (int) $form->submissions_count,
            unread_count: (int) $form->unread_count,
            updated_at: $form->updated_at?->toIso8601String(),
        );
    }
}
