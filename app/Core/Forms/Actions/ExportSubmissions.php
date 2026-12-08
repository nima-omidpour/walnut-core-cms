<?php

declare(strict_types=1);

namespace App\Core\Forms\Actions;

use App\Core\Forms\Enums\FormFieldType;
use App\Core\Forms\Models\Form;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Forms\Support\CsvCell;
use App\Core\I18n\JalaliDate;

/**
 * Writes a form's messages as CSV, oldest first: UTF-8 with a BOM so Excel reads Persian, one
 * column per field, and no cell that a spreadsheet would run as a formula (docs/07).
 */
final class ExportSubmissions
{
    /** @param  resource  $out */
    public function handle(Form $form, $out): void
    {
        $columns = $this->columns($form);

        fwrite($out, "\xEF\xBB\xBF");
        $this->write($out, [__('Date'), ...array_values($columns), __('Attachments'), __('Page')]);

        foreach (FormSubmission::query()->where('form_id', $form->id)->lazyById(200) as $submission) {
            $values = array_column($submission->data, 'value', 'name');

            $this->write($out, [
                $submission->created_at === null ? '' : JalaliDate::format($submission->created_at, 'Y/m/d H:i', null, false),
                ...array_map(fn (string $name): string => (string) ($values[$name] ?? ''), array_keys($columns)),
                implode('، ', array_column($submission->files ?? [], 'name')),
                (string) $submission->source,
            ]);
        }
    }

    /**
     * The form's fields, then any it no longer has but old messages still do.
     *
     * @return array<string, string> name => label
     */
    private function columns(Form $form): array
    {
        $columns = [];
        foreach ($form->definitionFields() as $field) {
            if ($field->type !== FormFieldType::File) {
                $columns[$field->name] = $field->label;
            }
        }

        foreach (FormSubmission::query()->where('form_id', $form->id)->select(['id', 'data'])->lazyById(500) as $submission) {
            foreach ($submission->data as $value) {
                $columns[$value['name']] ??= $value['label'];
            }
        }

        return $columns;
    }

    /**
     * @param  resource  $out
     * @param  list<string>  $cells
     */
    private function write($out, array $cells): void
    {
        fputcsv($out, array_map(CsvCell::escape(...), $cells), ',', '"', '');
    }
}
