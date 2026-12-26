<?php

declare(strict_types=1);

namespace App\Core\Navigation\Http\Requests;

use App\Core\I18n\Locale;
use App\Core\Navigation\Models\Menu;
use App\Core\Themes\MenuLocationRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /menus and PATCH /menus/{menu}; on update only the fields sent change. A location must
 * be one the active theme declares, except the one the menu already has (kept after a theme
 * change until someone picks another).
 */
final class MenuRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $sometimes = $this->isMethod('POST') ? [] : ['sometimes'];
        $locations = array_keys(app(MenuLocationRegistry::class)->all());
        $menu = $this->route('menu');
        if ($menu instanceof Menu && $menu->location !== null) {
            $locations[] = $menu->location;
        }

        return [
            'name' => [...$sometimes, 'required', 'string', 'max:100'],
            'locale' => ['sometimes', Rule::enum(Locale::class)],
            'location' => ['sometimes', 'nullable', 'string', Rule::in($locations)],
        ];
    }

    /**
     * @return array{name?: string, locale?: Locale, location?: string|null}
     */
    public function menuData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();
        $result = [];

        if (array_key_exists('name', $data)) {
            $result['name'] = (string) $data['name'];
        }
        if (array_key_exists('locale', $data)) {
            $result['locale'] = Locale::from((string) $data['locale']);
        }
        if (array_key_exists('location', $data)) {
            $result['location'] = $data['location'] === null ? null : (string) $data['location'];
        }

        return $result;
    }
}
