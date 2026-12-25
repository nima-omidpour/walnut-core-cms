<?php

declare(strict_types=1);

namespace App\Core\Navigation\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Content\Blocks\SafeUrl;
use App\Core\Navigation\Actions\SaveMenuItems;
use App\Core\Navigation\Enums\MenuLinkType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /menus/{menu}/items: every item of the menu, in tree order. `key` is the builder's own id
 * for an item (unique in the request); `parent_key` names the item it is nested under.
 */
final class SaveMenuItemsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'list', 'max:'.SaveMenuItems::MAX_ITEMS],
            ...ItemRules::upTo($this->input('items'), SaveMenuItems::MAX_ITEMS, [
                'items.*' => ['array:key,parent_key,label,type,entry_id,url,new_tab'],
                'items.*.key' => ['required', 'string', 'max:50', 'distinct'],
                'items.*.parent_key' => ['nullable', 'string', 'max:50'],
                'items.*.label' => ['required', 'string', 'max:150'],
                'items.*.type' => ['required', Rule::enum(MenuLinkType::class)],
                'items.*.entry_id' => ['nullable', 'required_if:items.*.type,entry', 'integer', 'min:1'],
                'items.*.url' => ['nullable', 'required_if:items.*.type,url', 'string', 'max:'.SafeUrl::MAX_LENGTH],
                'items.*.new_tab' => ['sometimes', 'boolean'],
            ]),
        ];
    }

    /**
     * @return list<array{key: string, parent_key: string|null, label: string, type: string, entry_id: int|null, url: string|null, new_tab: bool}>
     */
    public function items(): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = $this->validated('items', []);

        return array_map(fn (array $item): array => [
            'key' => (string) $item['key'],
            'parent_key' => isset($item['parent_key']) ? (string) $item['parent_key'] : null,
            'label' => (string) $item['label'],
            'type' => (string) $item['type'],
            'entry_id' => isset($item['entry_id']) ? (int) $item['entry_id'] : null,
            'url' => isset($item['url']) ? (string) $item['url'] : null,
            'new_tab' => (bool) ($item['new_tab'] ?? false),
        ], $items);
    }
}
