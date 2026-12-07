import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { AppearanceData } from '../../types/generated';

const appearance = `${API_BASE}/appearance`;

/** The themes on the server and the active theme's settings (task 3.8). */
export const appearanceQuery = queryOptions({
    queryKey: ['appearance'],
    queryFn: async (): Promise<AppearanceData> =>
        (await http.get<ApiItem<AppearanceData>>(appearance)).data.data,
});

export async function activateTheme(theme: string): Promise<AppearanceData> {
    return (await http.put<ApiItem<AppearanceData>>(`${appearance}/theme`, { theme })).data.data;
}

/** Saves some settings of the active theme; `theme` guards against it having changed. */
export async function saveThemeSettings(
    theme: string,
    values: Record<string, string | boolean>,
): Promise<AppearanceData> {
    return (await http.patch<ApiItem<AppearanceData>>(`${appearance}/settings`, { theme, values }))
        .data.data;
}
