<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\I18n\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /content-types/{type}/fields/{field}/place: the place picked on the field's map. */
final class DescribePlaceRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'locale' => ['nullable', Rule::enum(Locale::class)],
        ];
    }

    public function entryLocale(): Locale
    {
        return Locale::tryFrom($this->string('locale')->toString()) ?? Locale::default();
    }
}
