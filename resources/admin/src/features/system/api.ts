import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { LogData, SystemOverviewData } from '../../types/generated';

const system = `${API_BASE}/system`;

export const systemQuery = queryOptions({
    queryKey: ['system'],
    queryFn: async (): Promise<SystemOverviewData> =>
        (await http.get<ApiItem<SystemOverviewData>>(system)).data.data,
});

/** Page cache, rendered entry content and compiled views. */
export async function clearCache(): Promise<void> {
    await http.post(`${system}/cache`);
}

/**
 * The end of a log file (the newest one without a name). Needs a recent password confirmation
 * (the caller wraps this in `useConfirmedRun`).
 */
export async function fetchLog(file?: string): Promise<LogData> {
    return (await http.get<ApiItem<LogData>>(`${system}/logs`, { params: { file } })).data.data;
}
