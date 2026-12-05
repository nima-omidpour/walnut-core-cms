import type { MenuEntryData, MenuItemData, MenuLinkType } from '../../types/generated';
import type { TreeNode } from '../terms/tree';

/** Deepest level an item may sit at (0 is the top): three levels, as the server allows. */
export const MAX_MENU_DEPTH = 2;

/** An item in the builder, in tree order. New items have negative ids until saved. */
export type BuilderItem = TreeNode & {
    label: string;
    type: MenuLinkType;
    entry: MenuEntryData | null;
    url: string;
    new_tab: boolean;
};

/** One row of PUT /menus/{id}/items. */
export type MenuItemPayload = {
    key: string;
    parent_key: string | null;
    label: string;
    type: MenuLinkType;
    entry_id: number | null;
    url: string | null;
    new_tab: boolean;
};

let nextNewId = 0;

/** A fresh id for an item that is not saved yet (negative, so it never meets a real id). */
export function newItemId(): number {
    nextNewId -= 1;
    return nextNewId;
}

/** The saved items in tree order with their depths; an item whose parent is missing goes on top. */
export function toBuilderItems(items: MenuItemData[]): BuilderItem[] {
    const ids = new Set(items.map((item) => item.id));
    const children = new Map<number | null, MenuItemData[]>();
    for (const item of items) {
        const parent = item.parent_id !== null && ids.has(item.parent_id) ? item.parent_id : null;
        children.set(parent, [...(children.get(parent) ?? []), item]);
    }

    const result: BuilderItem[] = [];
    const seen = new Set<number>();
    const walk = (parent: number | null, depth: number) => {
        const list = [...(children.get(parent) ?? [])].sort(
            (a, b) => a.position - b.position || a.id - b.id,
        );
        for (const item of list) {
            if (seen.has(item.id)) {
                continue;
            }
            seen.add(item.id);
            result.push({
                id: item.id,
                parent_id: parent,
                depth,
                label: item.label,
                type: item.type,
                entry: item.entry,
                url: item.url ?? '',
                new_tab: item.new_tab,
            });
            walk(item.id, depth + 1);
        }
    };
    walk(null, 0);
    return result;
}

/** The request body: every item in tree order, parents named by key. */
export function toPayload(items: BuilderItem[]): MenuItemPayload[] {
    return items.map((item) => ({
        key: String(item.id),
        parent_key: item.parent_id === null ? null : String(item.parent_id),
        label: item.label.trim(),
        type: item.type,
        entry_id: item.type === 'entry' ? (item.entry?.id ?? null) : null,
        url: item.type === 'url' ? item.url.trim() : null,
        new_tab: item.new_tab,
    }));
}

/** True when saving would change nothing. */
export function samePayload(a: BuilderItem[], b: BuilderItem[]): boolean {
    return JSON.stringify(toPayload(a)) === JSON.stringify(toPayload(b));
}

/** Removes an item and everything nested under it. */
export function removeItem(items: BuilderItem[], id: number): BuilderItem[] {
    const index = items.findIndex((item) => item.id === id);
    if (index === -1) {
        return items;
    }
    const depth = items[index]?.depth ?? 0;
    let end = index + 1;
    while (end < items.length && (items[end]?.depth ?? 0) > depth) {
        end++;
    }
    return [...items.slice(0, index), ...items.slice(end)];
}

/** An entry link is shown on the site only while its entry is published. */
export function isHidden(item: BuilderItem): boolean {
    return (
        item.type === 'entry' &&
        (item.entry === null || item.entry.trashed || !item.entry.published)
    );
}
