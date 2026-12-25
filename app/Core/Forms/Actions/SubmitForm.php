<?php

declare(strict_types=1);

namespace App\Core\Forms\Actions;

use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Enums\FormFieldType;
use App\Core\Forms\Events\FormSubmitted;
use App\Core\Forms\Mail\FormSubmittedMail;
use App\Core\Forms\Models\Form;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Forms\Support\Attachments;
use App\Core\I18n\Digits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Checks what a visitor sent against the form's fields and stores it (docs/07 "Public forms"):
 * only declared fields are read, each within its size limit; attachments pass the upload checks.
 * The notification email is queued.
 */
final class SubmitForm
{
    public function __construct(private readonly Attachments $attachments) {}

    /**
     * @param  array<mixed>  $input  the request's body
     * @param  array<mixed>  $files  the request's files
     * @param  array{source?: string|null, ip?: string|null, user_agent?: string|null}  $meta
     *
     * @throws ValidationException keyed by field name
     */
    public function handle(Form $form, array $input, array $files, array $meta = []): FormSubmission
    {
        $errors = [];
        $values = [];
        $uploads = [];

        foreach ($form->definitionFields() as $field) {
            if ($field->only_when !== null && ($input[$field->only_when->field] ?? null) !== $field->only_when->value) {
                continue;
            }

            try {
                if ($field->type === FormFieldType::File) {
                    $file = $files[$field->name] ?? null;
                    if ($file instanceof UploadedFile) {
                        $uploads[] = [$field, $file, $this->attachments->check($field, $file)];
                    } elseif ($field->required) {
                        $this->fail($field, __(':field is required.', ['field' => $field->label]));
                    }

                    continue;
                }

                $value = $this->value($field, $input[$field->name] ?? null);
                if ($value !== null) {
                    $values[] = ['name' => $field->name, 'label' => $field->label, 'type' => $field->type->value, 'value' => $value];
                }
            } catch (ValidationException $e) {
                $errors[$field->name] = $e->validator->errors()->first();
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        if ($values === [] && $uploads === []) {
            throw ValidationException::withMessages(['form' => __('The form is empty.')]);
        }

        $size = array_sum(array_map(fn (array $upload): int => (int) $upload[1]->getSize(), $uploads));
        if ($uploads !== [] && ! $this->attachments->hasRoomFor($size)) {
            Log::warning('A form refused a file because there is no room for more attachments.', ['form' => $form->id]);

            throw ValidationException::withMessages(['form' => __('This form cannot take files right now. Please contact us another way.')]);
        }

        $submission = $this->store($form, $values, $uploads, $meta);

        FormSubmitted::dispatch($submission);
        $this->notify($form, $submission);

        return $submission;
    }

    /**
     * One field's value as it is stored, or null when it was left empty.
     */
    private function value(FormFieldData $field, mixed $raw): ?string
    {
        if ($raw !== null && ! is_string($raw)) {
            $this->fail($field, __(':field is not valid.', ['field' => $field->label]));
        }

        $value = trim(str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], (string) $raw));
        if ($field->type !== FormFieldType::Textarea) {
            $value = trim(str_replace("\n", ' ', $value));
        }

        if ($value === '') {
            if ($field->required) {
                $this->fail($field, __(':field is required.', ['field' => $field->label]));
            }

            return null;
        }

        if (! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $field->maxLength()) {
            $this->fail($field, __(':field is too long.', ['field' => $field->label]));
        }

        return match ($field->type) {
            FormFieldType::Email => filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                ? $value
                : $this->fail($field, __('Enter a valid email address.')),
            FormFieldType::Tel => preg_match('/^\+?[0-9 ()\-]{5,20}$/', $phone = Digits::toLatin($value)) === 1
                ? $phone
                : $this->fail($field, __('Enter a valid phone number.')),
            FormFieldType::Number => is_numeric($number = Digits::toLatin($value))
                ? $number
                : $this->fail($field, __(':field must be a number.', ['field' => $field->label])),
            FormFieldType::Select, FormFieldType::Radio => $field->optionLabel($value)
                ?? $this->fail($field, __(':field is not valid.', ['field' => $field->label])),
            FormFieldType::Checkbox => __('Yes'),
            default => $value,
        };
    }

    /**
     * @param  list<array{name: string, label: string, type: string, value: string}>  $values
     * @param  list<array{0: FormFieldData, 1: UploadedFile, 2: array{extension: string, mime: string, name: string}}>  $uploads
     * @param  array{source?: string|null, ip?: string|null, user_agent?: string|null}  $meta
     */
    private function store(Form $form, array $values, array $uploads, array $meta): FormSubmission
    {
        $files = [];

        try {
            foreach ($uploads as [$field, $file, $checked]) {
                $files[] = $this->attachments->store($field, $file, $checked);
            }

            return $form->submissions()->create([
                'data' => $values,
                'files' => $files,
                'files_size' => array_sum(array_column($files, 'size')),
                'source' => $this->limit($meta['source'] ?? null),
                'ip' => $meta['ip'] ?? null,
                'user_agent' => $this->limit($meta['user_agent'] ?? null),
            ]);
        } catch (Throwable $e) {
            $this->attachments->deletePaths(array_column($files, 'path'));

            throw $e;
        }
    }

    /** A mail problem must not lose a message that is already saved. */
    private function notify(Form $form, FormSubmission $submission): void
    {
        if ($form->notifyEmails() === []) {
            return;
        }

        try {
            Mail::to($form->notifyEmails())->queue(new FormSubmittedMail($submission));
        } catch (Throwable $e) {
            Log::warning('A form notification could not be queued.', ['form' => $form->id, 'error' => $e->getMessage()]);
        }
    }

    private function limit(?string $value): ?string
    {
        return $value === null || $value === '' ? null : Str::limit(mb_scrub($value), 500, '');
    }

    private function fail(FormFieldData $field, string $message): never
    {
        throw ValidationException::withMessages([$field->name => $message]);
    }
}
