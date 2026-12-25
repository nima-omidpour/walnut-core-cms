import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { BackupsData } from '../../types/generated';

const backups = `${API_BASE}/backups`;

/** Query key of the backups screen's data, for refreshing it. */
export const BACKUPS_KEY = ['backups'] as const;

/** The files, the result of the last run and whether backups can run at all. */
export const backupsQuery = queryOptions({
    queryKey: BACKUPS_KEY,
    queryFn: async (): Promise<BackupsData> =>
        (await http.get<ApiItem<BackupsData>>(backups)).data.data,
});

/**
 * Queues a backup ("Back up now"); it appears in the list when the queue has run it. Needs a recent
 * password confirmation (the caller wraps this in `useConfirmedRun`).
 */
export async function startBackup(): Promise<void> {
    await http.post(backups);
}

/**
 * A link that downloads one backup, valid for two minutes and only for this user. Needs a recent
 * password confirmation (the caller wraps this in `useConfirmedRun`).
 */
export async function createDownloadLink(name: string): Promise<string> {
    return (
        await http.post<ApiItem<{ url: string }>>(`${backups}/${encodeURIComponent(name)}/link`)
    ).data.data.url;
}
