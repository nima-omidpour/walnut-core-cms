<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\I18n\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /entries/{entry}/translations: the language to translate into. */
final class CreateTranslationRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['locale' => ['required', Rule::enum(Locale::class)]];
    }

    public function targetLocale(): Locale
    {
        return Locale::from($this->string('locale')->toString());
    }
}
