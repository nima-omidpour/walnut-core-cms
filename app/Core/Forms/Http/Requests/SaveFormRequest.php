<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Enums\FormFieldType;
use App\Core\Forms\Enums\FormFieldWidth;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /forms and PATCH /forms/{form}; on update only what is sent changes. A module's form keeps
 * the fields its code declares, whatever is sent. Conditions (`only_when`) are for forms declared
 * in code, whose theme can show and hide fields, so they are not accepted here.
 */
final class SaveFormRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $sometimes = $this->isMethod('POST') ? [] : ['sometimes'];

        return [
            'name' => [...$sometimes, 'required', 'string', 'max:190'],

            'fields' => [...$sometimes, 'required', 'array', 'list', 'min:1', 'max:50'],
            ...ItemRules::upTo($this->input('fields'), 50, [
                'fields.*' => ['array'],
                'fields.*.name' => ['required', 'string', 'regex:'.FormFieldData::NAME_PATTERN, 'distinct'],
                'fields.*.type' => ['required', Rule::enum(FormFieldType::class)],
                'fields.*.label' => ['required', 'string', 'max:190'],
                'fields.*.required' => ['sometimes', 'boolean'],
                'fields.*.placeholder' => ['sometimes', 'nullable', 'string', 'max:190'],
                'fields.*.help' => ['sometimes', 'nullable', 'string', 'max:500'],
                'fields.*.width' => ['sometimes', Rule::enum(FormFieldWidth::class)],
                'fields.*.options' => ['sometimes', 'array', 'list', 'max:100'],
                'fields.*.options.*.value' => ['required', 'string', 'max:190'],
                'fields.*.options.*.label' => ['required', 'string', 'max:190'],
                'fields.*.max_length' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
                'fields.*.extensions' => ['sometimes', 'array', 'list'],
                'fields.*.extensions.*' => ['string', Rule::in(FormFieldData::FILE_EXTENSIONS)],
                'fields.*.max_size_mb' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.FormFieldData::MAX_FILE_MB],
            ]),

            'settings' => ['sometimes', 'array'],
            'settings.submit_label' => ['sometimes', 'nullable', 'string', 'max:60'],
            'settings.success_message' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'settings.captcha' => ['sometimes', 'boolean'],
            'settings.notify' => ['sometimes', 'array', 'list', 'max:5'],
            ...ItemRules::upTo($this->input('settings.notify'), 5, ['settings.notify.*' => ['string', 'email', 'max:190', 'distinct']]),
        ];
    }

    /**
     * Choice fields need choices.
     *
     * @return list<Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ((array) $this->input('fields', []) as $index => $field) {
                $type = is_array($field) && is_string($field['type'] ?? null) ? FormFieldType::tryFrom($field['type']) : null;

                if ($type !== null && $type->hasOptions() && ($field['options'] ?? []) === []) {
                    $validator->errors()->add("fields.{$index}.options", __('Add at least one option.'));
                }
            }
        }];
    }

    /**
     * @return array{name?: string, fields?: list<FormFieldData>, settings?: array{submit_label?: string|null, success_message?: string|null, notify?: list<string>, captcha?: bool}}
     */
    public function formData(): array
    {
        /** @var array{name?: string, fields?: list<array<string, mixed>>, settings?: array{submit_label?: string|null, success_message?: string|null, notify?: list<string>, captcha?: bool}} $data */
        $data = $this->validated();
        $result = [];

        if (isset($data['name'])) {
            $result['name'] = $data['name'];
        }
        if (isset($data['fields'])) {
            $result['fields'] = array_map(FormFieldData::fromStored(...), $data['fields']);
        }
        if (isset($data['settings'])) {
            $result['settings'] = $data['settings'];
        }

        return $result;
    }
}
