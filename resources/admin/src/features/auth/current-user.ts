import { useQuery } from '@tanstack/react-query';
import type { CurrentUserData } from '../../types/generated';
import { meQueryOptions } from './api';

/** The signed-in user (already loaded by the route guard), or undefined while it is not. */
export function useCurrentUser(): CurrentUserData | undefined {
    return useQuery(meQueryOptions).data;
}

/**
 * Whether the user holds a permission. Hiding a control is only a convenience: the server still
 * answers 403 to anyone without the permission.
 */
export function can(
    user: Pick<CurrentUserData, 'permissions'> | undefined,
    permission: string,
): boolean {
    return user?.permissions.includes(permission) ?? false;
}
