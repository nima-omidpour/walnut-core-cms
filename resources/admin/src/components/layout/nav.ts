import type { CurrentUserData } from '../../types/generated';

export type NavItem = {
    to: '/' | '/users' | '/roles';
    label: string;
    /** Permission the user needs to see this item; undefined means everyone signed in. */
    permission?: string;
};

export type NavGroup = {
    label: string;
    items: NavItem[];
};

// Grouped by job (docs/01 UX direction). Later milestones add Content, Media and Settings.
export const navGroups: NavGroup[] = [
    { label: 'کار روزانه', items: [{ to: '/', label: 'داشبورد' }] },
    {
        label: 'مدیریت',
        items: [
            { to: '/users', label: 'کاربران', permission: 'users.view' },
            { to: '/roles', label: 'نقش‌ها', permission: 'roles.view' },
        ],
    },
];

/** Only what the user may use; groups left empty disappear. The server still enforces everything. */
export function visibleNav(user: Pick<CurrentUserData, 'permissions'>): NavGroup[] {
    return navGroups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) =>
                    item.permission === undefined || user.permissions.includes(item.permission),
            ),
        }))
        .filter((group) => group.items.length > 0);
}
