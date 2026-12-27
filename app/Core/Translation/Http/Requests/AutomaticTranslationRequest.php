<?php

declare(strict_types=1);

namespace App\Core\Translation\Http\Requests;

use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /entries/{entry}/translations/automatic: the languages to translate into. */
final class AutomaticTranslationRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(SiteLanguages $languages): array
    {
        return [
            'locales' => ['required', 'list', 'max:5'],
            'locales.*' => ['distinct', Rule::enum(Locale::class)->only($languages->enabled())],
        ];
    }

    /**
     * @return list<Locale>
     */
    public function locales(): array
    {
        return array_values(array_map(fn (mixed $code): Locale => Locale::from((string) $code), (array) $this->validated('locales')));
    }
}
