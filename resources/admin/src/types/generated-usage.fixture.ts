// Compile-only fixture: `npm run typecheck` fails if generated.ts is missing or a Data class
// changes shape in a way this admin code does not expect.
import type { ApiItem, ApiPage } from './api';
import type { CurrentUserData, RoleData, UserData } from './generated';

export const me: ApiItem<CurrentUserData> = {
    data: {
        id: 1,
        name: 'مدیر',
        email: 'admin@example.test',
        mobile: null,
        locale: 'fa',
        roles: ['super_admin'],
        permissions: ['users.view'],
        two_factor: { enabled: false, required: false, recovery_codes_left: 0 },
    },
};

export const users: ApiPage<UserData> = {
    data: [
        {
            id: 1,
            name: 'مدیر',
            email: 'admin@example.test',
            mobile: '09120000000',
            locale: 'fa',
            is_active: true,
            roles: [{ id: 1, name: 'super_admin', level: 100 }],
            two_factor_enabled: false,
            last_login_at: null,
            created_at: '2026-01-01T00:00:00+00:00',
            updated_at: '2026-01-01T00:00:00+00:00',
        },
    ],
    meta: { current_page: 1, per_page: 25, total: 1, last_page: 1 },
    links: { prev: null, next: null },
};

export const role: RoleData = {
    id: 1,
    name: 'editor',
    level: 50,
    is_system: true,
    requires_two_factor: false,
    permissions: ['content.publish'],
    users_count: 0,
    created_at: null,
    updated_at: null,
};
