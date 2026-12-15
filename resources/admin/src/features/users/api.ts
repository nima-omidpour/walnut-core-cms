import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem, ApiPage } from '../../types/api';
import type { RoleData, UserData } from '../../types/generated';

export type PermissionGroup = { module: string; permissions: string[] };

export type RoleOption = Pick<RoleData, 'id' | 'name'>;

export type UserInput = {
    name: string;
    email: string;
    mobile: string | null;
    locale: 'fa' | 'en';
    is_active: boolean;
    roles: number[];
    /** Only sent when a password is set (always on create). */
    password?: string;
    /** The updated_at the form loaded; the server answers 409 if the user changed since. */
    updated_at?: string | null;
};

export type RoleInput = {
    name: string;
    level: number;
    permissions: string[];
    /** Members must set up two-factor authentication (task 3.6). */
    requires_two_factor: boolean;
    updated_at?: string | null;
};

/** Every role, for pickers. The admin API allows 100 per page, which covers the roles we ship. */
export const roleOptionsQuery = queryOptions({
    queryKey: ['roles', 'options'],
    queryFn: async (): Promise<RoleOption[]> =>
        (
            await http.get<ApiPage<RoleData>>(`${API_BASE}/roles`, {
                params: { 'page[size]': 100 },
            })
        ).data.data,
});

/** The permission catalogue grouped by module (GET /permissions). Never changes while the app runs. */
export const permissionGroupsQuery = queryOptions({
    queryKey: ['permissions'],
    queryFn: async (): Promise<PermissionGroup[]> =>
        (await http.get<ApiItem<PermissionGroup[]>>(`${API_BASE}/permissions`)).data.data,
    staleTime: Infinity,
});

export async function createUser(input: UserInput): Promise<UserData> {
    return (await http.post<ApiItem<UserData>>(`${API_BASE}/users`, input)).data.data;
}

export async function updateUser(id: number, input: UserInput): Promise<UserData> {
    return (await http.patch<ApiItem<UserData>>(`${API_BASE}/users/${id}`, input)).data.data;
}

/** Needs the password confirmation (423); the server refuses yourself, higher roles and the last Super Admin. */
export async function deleteUser(id: number): Promise<void> {
    await http.delete(`${API_BASE}/users/${id}`);
}

export async function createRole(input: RoleInput): Promise<unknown> {
    return (await http.post<ApiItem<unknown>>(`${API_BASE}/roles`, input)).data.data;
}

/** Only the given fields change; Super Admin accepts only `requires_two_factor`. */
export async function updateRole(id: number, input: Partial<RoleInput>): Promise<unknown> {
    return (await http.patch<ApiItem<unknown>>(`${API_BASE}/roles/${id}`, input)).data.data;
}
