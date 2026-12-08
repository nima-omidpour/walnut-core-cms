<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use App\Core\Forms\Models\FormSubmission;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What one visitor sent. */
#[TypeScript]
final class FormSubmissionData extends Data
{
    /**
     * @param  list<FormValueData>  $values
     * @param  list<FormFileData>  $files
     */
    public function __construct(
        public int $id,
        public int $form_id,
        public array $values,
        public array $files,
        public ?string $source,
        public ?string $ip,
        public ?string $user_agent,
        public bool $read,
        public ?string $created_at,
    ) {}

    public static function fromModel(FormSubmission $submission): self
    {
        return new self(
            id: $submission->id,
            form_id: $submission->form_id,
            values: array_values(array_map(
                fn (array $value): FormValueData => new FormValueData($value['name'], $value['label'], $value['type'], $value['value']),
                $submission->data,
            )),
            files: array_values(array_map(
                fn (array $file): FormFileData => new FormFileData($file['label'], $file['name'], $file['size']),
                $submission->files ?? [],
            )),
            source: $submission->source,
            ip: $submission->ip,
            user_agent: $submission->user_agent,
            read: $submission->read_at !== null,
            created_at: $submission->created_at?->toIso8601String(),
        );
    }
}
