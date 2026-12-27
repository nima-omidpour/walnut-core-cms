import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { SettingsGroupData } from '../../types/generated';

const settings = `${API_BASE}/settings`;

/** Every settings query starts with this key. */
export const SETTINGS_KEY = ['settings'] as const;

/** The settings groups the signed-in user may view, with their fields and values. */
export const settingsQuery = queryOptions({
    queryKey: SETTINGS_KEY,
    queryFn: async (): Promise<SettingsGroupData[]> =>
        (await http.get<ApiItem<SettingsGroupData[]>>(settings)).data.data,
});

/** Translates one sentence with the saved settings (ADR 0021). */
export async function testTranslation(): Promise<{ ok: boolean; message: string }> {
    return (
        await http.post<ApiItem<{ ok: boolean; message: string }>>(`${settings}/translation/test`)
    ).data.data;
}

/** Saves some values of one group. The scripts group has its own route (password confirmation). */
export async function saveSettingsGroup(
    group: string,
    values: Record<string, unknown>,
): Promise<SettingsGroupData> {
    const url = group === 'scripts' ? `${settings}/scripts` : `${settings}/${group}`;
    return (await http.patch<ApiItem<SettingsGroupData>>(url, { values })).data.data;
}
