import {
    Brush,
    ClipboardList,
    DatabaseBackup,
    FileText,
    FolderTree,
    HeartPulse,
    History,
    Images,
    Library,
    LayoutDashboard,
    ListTree,
    Newspaper,
    Palette,
    PenLine,
    Settings,
    Shield,
    Signpost,
    SlidersHorizontal,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { typeIcon } from '../../features/content-types/api';
import type { ContentTypeData, CurrentUserData } from '../../types/generated';

export type NavTarget =
    | '/'
    | '/posts'
    | '/pages'
    | '/terms'
    | '/library'
    | '/media'
    | '/forms'
    | '/menus'
    | '/appearance'
    | '/settings'
    | '/redirects'
    | '/activity'
    | '/backups'
    | '/system'
    | '/users'
    | '/roles'
    | '/profile'
    | '/content/$type';

export type NavItem = {
    to: NavTarget;
    /** Route params; only the list of a module's content type has one. */
    params?: { type: string };
    /** Translation key of the label. */
    labelKey: string;
    /** A label that needs no translation (a content type's own); wins over labelKey. */
    label?: string;
    icon: LucideIcon;
    /** Permission the user needs to see this item; undefined means everyone signed in. */
    permission?: string;
};

export type NavGroup = {
    labelKey: string;
    icon: LucideIcon;
    items: NavItem[];
};

// Grouped by job (docs/05): content, site appearance, management. Posts, pages, media,
// menus, theme and settings join their groups when their screens exist (M1 and later).
export const navGroups: NavGroup[] = [
    {
        labelKey: 'nav.groups.content',
        icon: PenLine,
        items: [
            { to: '/', labelKey: 'nav.dashboard', icon: LayoutDashboard },
            { to: '/posts', labelKey: 'nav.posts', icon: Newspaper, permission: 'content.view' },
            { to: '/pages', labelKey: 'nav.pages', icon: FileText, permission: 'content.view' },
            { to: '/terms', labelKey: 'nav.terms', icon: FolderTree, permission: 'content.terms' },
            { to: '/library', labelKey: 'nav.library', icon: Library, permission: 'content.view' },
            { to: '/media', labelKey: 'nav.media', icon: Images, permission: 'media.view' },
            { to: '/forms', labelKey: 'nav.forms', icon: ClipboardList, permission: 'forms.view' },
        ],
    },
    {
        labelKey: 'nav.groups.appearance',
        icon: Brush,
        items: [
            { to: '/menus', labelKey: 'nav.menus', icon: ListTree, permission: 'menus.manage' },
            {
                to: '/appearance',
                labelKey: 'nav.appearance',
                icon: Palette,
                permission: 'themes.manage',
            },
        ],
    },
    {
        labelKey: 'nav.groups.manage',
        icon: SlidersHorizontal,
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
            {
                to: '/system',
                labelKey: 'nav.system',
                icon: HeartPulse,
                permission: 'system.view',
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

/** A key unique among the items, for React lists and command ids. */
export function navKey(item: NavItem): string {
    return item.params === undefined ? item.to : `/content/${item.params.type}`;
}

/** The list of each content type a module registered goes right after pages (task 3.2). */
function withContentTypes(items: NavItem[], types: ContentTypeData[]): NavItem[] {
    const extra = types
        .filter((type) => !type.built_in)
        .map<NavItem>((type) => ({
            to: '/content/$type',
            params: { type: type.name },
            labelKey: '',
            label: type.label,
            icon: typeIcon(type.icon),
            permission: 'content.view',
        }));
    const at = items.findIndex((item) => item.to === '/pages');
    return at === -1 ? items : [...items.slice(0, at + 1), ...extra, ...items.slice(at + 1)];
}

/** Only what the user may use; groups left empty disappear. The server still enforces everything. */
export function visibleNav(
    user: Pick<CurrentUserData, 'permissions'>,
    contentTypes: ContentTypeData[] = [],
): NavGroup[] {
    return navGroups
        .map((group) => ({
            ...group,
            items: withContentTypes(group.items, contentTypes).filter(
                (item) =>
                    item.permission === undefined || user.permissions.includes(item.permission),
            ),
        }))
        .filter((group) => group.items.length > 0);
}
