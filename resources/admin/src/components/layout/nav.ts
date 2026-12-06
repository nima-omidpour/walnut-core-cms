import {
    DatabaseBackup,
    FileText,
    FolderTree,
    History,
    Images,
    LayoutDashboard,
    ListTree,
    Newspaper,
    Settings,
    Shield,
    Signpost,
    Users,
    type LucideIcon,
} from 'lucide-react';
import type { CurrentUserData } from '../../types/generated';

export type NavTarget =
    | '/'
    | '/posts'
    | '/pages'
    | '/terms'
    | '/media'
    | '/menus'
    | '/settings'
    | '/redirects'
    | '/activity'
    | '/backups'
    | '/users'
    | '/roles'
    | '/profile';

export type NavItem = {
    to: NavTarget;
    /** Translation key of the label. */
    labelKey: string;
    icon: LucideIcon;
    /** Permission the user needs to see this item; undefined means everyone signed in. */
    permission?: string;
};

export type NavGroup = {
    labelKey: string;
    items: NavItem[];
};

// Grouped by job (docs/05): daily work, site appearance, management. Posts, pages, media,
// menus, theme and settings join their groups when their screens exist (M1 and later).
export const navGroups: NavGroup[] = [
    {
        labelKey: 'nav.groups.daily',
        items: [
            { to: '/', labelKey: 'nav.dashboard', icon: LayoutDashboard },
            { to: '/posts', labelKey: 'nav.posts', icon: Newspaper, permission: 'content.view' },
            { to: '/pages', labelKey: 'nav.pages', icon: FileText, permission: 'content.view' },
            { to: '/terms', labelKey: 'nav.terms', icon: FolderTree, permission: 'content.terms' },
            { to: '/media', labelKey: 'nav.media', icon: Images, permission: 'media.view' },
        ],
    },
    {
        labelKey: 'nav.groups.appearance',
        items: [
            { to: '/menus', labelKey: 'nav.menus', icon: ListTree, permission: 'menus.manage' },
        ],
    },
    {
        labelKey: 'nav.groups.manage',
        items: [
            {
                to: '/redirects',
                labelKey: 'nav.redirects',
                icon: Signpost,
                permission: 'redirects.manage',
            },
            {
                to: '/activity',
                labelKey: 'nav.activity',
                icon: History,
                permission: 'activity.view',
            },
            {
                to: '/backups',
                labelKey: 'nav.backups',
                icon: DatabaseBackup,
                permission: 'backups.view',
            },
            { to: '/users', labelKey: 'nav.users', icon: Users, permission: 'users.view' },
            { to: '/roles', labelKey: 'nav.roles', icon: Shield, permission: 'roles.view' },
            {
                to: '/settings',
                labelKey: 'nav.settings',
                icon: Settings,
                permission: 'settings.view',
            },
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
