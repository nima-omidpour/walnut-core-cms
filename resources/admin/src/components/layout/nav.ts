import type { CurrentUserData } from '../../types/generated';

export type NavItem = {
    to: '/' | '/users' | '/roles';
    /** Translation key of the label. */
    labelKey: string;
    /** Permission the user needs to see this item; undefined means everyone signed in. */
    permission?: string;
};

export type NavGroup = {
    labelKey: string;
    items: NavItem[];
};

// Grouped by job (docs/01 UX direction). Later milestones add Content, Media and Settings.
export const navGroups: NavGroup[] = [
    { labelKey: 'nav.groups.daily', items: [{ to: '/', labelKey: 'nav.dashboard' }] },
    {
        labelKey: 'nav.groups.manage',
        items: [
            { to: '/users', labelKey: 'nav.users', permission: 'users.view' },
            { to: '/roles', labelKey: 'nav.roles', permission: 'roles.view' },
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
