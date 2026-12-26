import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem, ApiPage } from '../../types/api';
import type {
    EntrySummaryData,
    Locale,
    MenuData,
    MenuLocationData,
    MenuSummaryData,
} from '../../types/generated';
import type { MenuItemPayload } from './menu-tree';

const menus = `${API_BASE}/menus`;

/** Every menu query starts with this key, so one invalidation refreshes them all. */
export const MENUS_KEY = ['menus'] as const;

export const menusQuery = queryOptions({
    queryKey: [...MENUS_KEY, 'list'],
    queryFn: async (): Promise<MenuSummaryData[]> =>
        (await http.get<ApiItem<MenuSummaryData[]>>(menus)).data.data,
});

export const menuLocationsQuery = queryOptions({
    queryKey: [...MENUS_KEY, 'locations'],
    queryFn: async (): Promise<MenuLocationData[]> =>
        (await http.get<ApiItem<MenuLocationData[]>>(`${menus}/locations`)).data.data,
});

export const menuQuery = (id: number) =>
    queryOptions({
        queryKey: [...MENUS_KEY, 'item', id],
        queryFn: async (): Promise<MenuData> =>
            (await http.get<ApiItem<MenuData>>(`${menus}/${id}`)).data.data,
    });

export async function createMenu(input: {
    name: string;
    locale?: Locale;
    location?: string | null;
}): Promise<MenuData> {
    return (await http.post<ApiItem<MenuData>>(menus, input)).data.data;
}

export async function updateMenu(
    id: number,
    input: { name?: string; locale?: Locale; location?: string | null },
): Promise<MenuData> {
    return (await http.patch<ApiItem<MenuData>>(`${menus}/${id}`, input)).data.data;
}

export async function saveMenuItems(id: number, items: MenuItemPayload[]): Promise<MenuData> {
    return (await http.put<ApiItem<MenuData>>(`${menus}/${id}/items`, { items })).data.data;
}

export async function deleteMenu(id: number): Promise<void> {
    await http.delete(`${menus}/${id}`);
}

/** Pages and posts for the "add links" panel: newest first, trashed ones left out; of one language when given. */
export async function searchEntries(search: string, locale?: Locale): Promise<EntrySummaryData[]> {
    const params: Record<string, string | number> = { 'page[size]': 20, sort: '-updated_at' };
    if (locale !== undefined) {
        params['filter[locale]'] = locale;
    }
    if (search.trim() !== '') {
        params['filter[search]'] = search.trim();
    }
    return (await http.get<ApiPage<EntrySummaryData>>(`${API_BASE}/entries`, { params })).data.data;
}
