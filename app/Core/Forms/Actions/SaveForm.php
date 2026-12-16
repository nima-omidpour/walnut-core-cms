<?php

declare(strict_types=1);

namespace App\Core\Forms\Actions;

use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Models\Form;

/** Creates or changes a form. Only the keys given change. */
final class SaveForm
{
    /**
     * @param  array{name?: string, fields?: list<FormFieldData>, settings?: array{submit_label?: string|null, success_message?: string|null, notify?: list<string>, captcha?: bool}}  $data
     */
    public function handle(?Form $form, array $data): Form
    {
        $form ??= new Form(['fields' => []]);

        if (isset($data['name'])) {
            $form->name = $data['name'];
        }

        // A module's form asks what its code says.
        if (isset($data['fields']) && ! $form->isRegistered()) {
            $form->fields = array_map(fn (FormFieldData $field): array => $field->toArray(), $data['fields']);
        }

        if (isset($data['settings'])) {
            $form->settings = [...($form->settings ?? []), ...$data['settings']];
        }

        $form->save();

        return $form;
    }
}
