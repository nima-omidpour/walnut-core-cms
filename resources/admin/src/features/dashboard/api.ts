import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { DashboardData } from '../../types/generated';

/** Query key of the dashboard, for refreshing it after a change elsewhere. */
export const DASHBOARD_KEY = ['dashboard'] as const;

/** The cards the signed-in user may see, with their data (GET /dashboard, task 1.21). */
export const dashboardQuery = queryOptions({
    queryKey: DASHBOARD_KEY,
    queryFn: async (): Promise<DashboardData> =>
        (await http.get<ApiItem<DashboardData>>(`${API_BASE}/dashboard`)).data.data,
    staleTime: 30_000,
});
