import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiPage } from '../../types/api';
import type { UserData } from '../../types/generated';

/** The activity log (docs/04, task 2.6): a read-only DataTable over this endpoint. */
export const ACTIVITY_ENDPOINT = `${API_BASE}/activity`;

/** Query key of the list, for refreshing it. */
export const ACTIVITY_KEY = 'activity';

/** The modules the log writes, in the order the filter lists them (ActivityLog::MODULES). */
export const ACTIVITY_MODULES = [
    'auth',
    'users',
    'content',
    'media',
    'navigation',
    'redirects',
    'forms',
    'settings',
    'system',
] as const;

/** The period filter: `today` and the last 7, 30 or 90 days (Tehran days). */
export const ACTIVITY_PERIODS = ['today', '7d', '30d', '90d'] as const;

/** Users for the user filter. Only fetched by people who may see the users list. */
export const activityUsersQuery = queryOptions({
    queryKey: ['activity', 'users'],
    queryFn: async (): Promise<UserData[]> =>
        (
            await http.get<ApiPage<UserData>>(`${API_BASE}/users`, {
                params: { 'page[size]': 100 },
            })
        ).data.data,
});
