import { Link, useMatchRoute } from '@tanstack/react-router';
import { ChevronDown, Pin, PinOff } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { cn } from '../../lib/utils';
import { toast } from '../ui/toaster';
import { navKey, type NavGroup, type NavItem } from './nav';
import { PINNED_LIMIT, usePinnedNav } from './use-pinned-nav';

const ROW =
    'flex min-h-11 w-full items-center gap-2.5 rounded-lg px-2.5 text-sm hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset';

function MenuLink({
    item,
    className,
    onNavigate,
}: {
    item: NavItem;
    className?: string;
    onNavigate?: () => void;
}) {
    const { t } = useTranslation();

    return (
        <Link
            to={item.to}
            params={item.params as never}
            onClick={onNavigate}
            activeOptions={{ exact: item.to === '/' }}
            className={cn(ROW, 'text-secondary-foreground', className)}
            activeProps={{
                className:
                    'bg-highlight font-semibold text-highlight-foreground hover:bg-highlight hover:text-highlight-foreground',
            }}
        >
            <item.icon className="size-[18px] shrink-0" aria-hidden="true" />
            <span className="min-w-0 truncate">{item.label ?? t(item.labelKey)}</span>
        </Link>
    );
}

/** The rounded line beside an open group's links, centred under the group's icon. */
const RAIL =
    'relative ms-4.5 flex flex-col gap-0.5 py-1 ps-1.5 before:absolute before:inset-y-2 before:start-0 before:w-0.5 before:rounded-full before:bg-border';

/** A link's marker on the rail: short and grey on hover, longer in the accent colour when current. */
const RAIL_MARK =
    'before:absolute before:inset-y-2.5 before:-start-1.5 before:w-0.5 before:scale-y-0 before:rounded-full before:bg-muted-foreground before:transition-transform before:duration-200 hover:before:scale-y-50 has-[a[aria-current=page]]:before:scale-y-100 has-[a[aria-current=page]]:before:bg-primary motion-reduce:before:transition-none';

/** A link with its pin button, which shows on hover and focus, and always on touch screens. */
function PinnableLink({
    item,
    pinned,
    className,
    onTogglePin,
    onNavigate,
}: {
    item: NavItem;
    pinned: boolean;
    className?: string;
    onTogglePin: (item: NavItem) => void;
    onNavigate?: () => void;
}) {
    const { t } = useTranslation();
    const label = t(pinned ? 'nav.unpin' : 'nav.pin', { name: item.label ?? t(item.labelKey) });
    const Icon = pinned ? PinOff : Pin;

    return (
        <li className={cn('group/row relative', className)}>
            <MenuLink item={item} className="pe-8" onNavigate={onNavigate} />
            <button
                type="button"
                onClick={() => onTogglePin(item)}
                aria-label={label}
                title={label}
                className="absolute inset-y-0 end-0 flex w-8 items-center justify-center rounded-lg text-muted-foreground opacity-0 transition-opacity group-hover/row:opacity-100 hover:text-foreground focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset motion-reduce:transition-none [@media(hover:none)]:opacity-100"
            >
                <Icon className="size-4" aria-hidden="true" />
            </button>
        </li>
    );
}

function MenuGroup({
    group,
    open,
    current,
    pinnedKeys,
    onToggle,
    onTogglePin,
    onNavigate,
}: {
    group: NavGroup;
    open: boolean;
    /** The screen being shown belongs to this group. */
    current: boolean;
    pinnedKeys: Set<string>;
    onToggle: () => void;
    onTogglePin: (item: NavItem) => void;
    onNavigate?: () => void;
}) {
    const { t } = useTranslation();
    const panelId = useId();

    return (
        <li>
            <button
                type="button"
                onClick={onToggle}
                aria-expanded={open}
                aria-controls={panelId}
                className={cn(ROW, current ? 'font-semibold' : 'text-secondary-foreground')}
            >
                <group.icon className="size-[18px] shrink-0" aria-hidden="true" />
                <span className="flex-1 text-start">{t(group.labelKey)}</span>
                <ChevronDown
                    className={cn(
                        'size-4 shrink-0 text-muted-foreground transition-transform duration-300 motion-reduce:transition-none',
                        open && 'rotate-180',
                    )}
                    aria-hidden="true"
                />
            </button>

            {/* A grid row going from 0fr to 1fr animates to the list's own height. */}
            <div
                id={panelId}
                inert={!open}
                className={cn(
                    'grid transition-[grid-template-rows,opacity] duration-300 ease-out motion-reduce:transition-none',
                    open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0',
                )}
            >
                <div className="overflow-hidden">
                    <ul className={RAIL}>
                        {group.items.map((item) => (
                            <PinnableLink
                                key={navKey(item)}
                                item={item}
                                pinned={pinnedKeys.has(navKey(item))}
                                className={RAIL_MARK}
                                onTogglePin={onTogglePin}
                                onNavigate={onNavigate}
                            />
                        ))}
                    </ul>
                </div>
            </div>
        </li>
    );
}

/**
 * The sidebar's links: the dashboard, the user's pins, then one expandable menu per group. One
 * group is open at a time, and moving to a screen opens its group unless the screen is pinned. A
 * group with a single link is just that link.
 */
export function SidebarMenu({
    userId,
    groups,
    onNavigate,
}: {
    userId: number;
    groups: NavGroup[];
    onNavigate?: () => void;
}) {
    const { t } = useTranslation();
    const pinnedId = useId();
    const matchRoute = useMatchRoute();
    const dashboard = groups.flatMap((group) => group.items).find((item) => item.to === '/');
    const menus = groups
        .map((group) => ({ ...group, items: group.items.filter((item) => item.to !== '/') }))
        .filter((group) => group.items.length > 0);

    // Only what sits inside an expandable group is worth pinning. A saved pin the user may no
    // longer use matches nothing here and stays hidden.
    const pinnable = new Map(
        menus
            .filter((group) => group.items.length > 1)
            .flatMap((group) => group.items.map((item) => [navKey(item), item] as const)),
    );
    const [saved, save] = usePinnedNav(userId);
    const pinned = saved.flatMap((key) => pinnable.get(key) ?? []);
    const pinnedKeys = new Set(pinned.map(navKey));

    function togglePin(item: NavItem) {
        const key = navKey(item);
        if (saved.includes(key)) {
            save(saved.filter((other) => other !== key));
        } else if (pinned.length >= PINNED_LIMIT) {
            toast(t('nav.pinLimit'));
        } else {
            save([...saved, key]);
        }
    }

    const currentGroup = menus.find((group) =>
        group.items.some(
            (item) =>
                matchRoute({ to: item.to, params: item.params as never, fuzzy: true }) !== false,
        ),
    );
    const currentItem = currentGroup?.items.find(
        (item) => matchRoute({ to: item.to, params: item.params as never, fuzzy: true }) !== false,
    );
    const currentKey = currentItem ? navKey(currentItem) : null;
    // A pinned screen is already in view, so its group stays as it was.
    const toOpen =
        currentKey !== null && !pinnedKeys.has(currentKey) ? currentGroup?.labelKey : undefined;

    const [state, setState] = useState({ at: currentKey, open: toOpen ?? null });

    // Another screen: open its group. Screens outside every group leave the menu as it was.
    if (state.at !== currentKey) {
        setState({ at: currentKey, open: toOpen ?? state.open });
    }

    return (
        <ul className="flex flex-col gap-1">
            {dashboard && (
                <li>
                    <MenuLink item={dashboard} onNavigate={onNavigate} />
                </li>
            )}
            {pinned.length > 0 && (
                <li className="mb-1 border-b pb-2">
                    <p id={pinnedId} className="px-2.5 py-1 text-xs text-muted-foreground">
                        {t('nav.pinned')}
                    </p>
                    <ul aria-labelledby={pinnedId} className="flex flex-col gap-0.5">
                        {pinned.map((item) => (
                            <PinnableLink
                                key={navKey(item)}
                                item={item}
                                pinned
                                onTogglePin={togglePin}
                                onNavigate={onNavigate}
                            />
                        ))}
                    </ul>
                </li>
            )}
            {menus.map((group) => {
                const [only, ...others] = group.items;

                return only && others.length === 0 ? (
                    <li key={group.labelKey}>
                        <MenuLink item={only} onNavigate={onNavigate} />
                    </li>
                ) : (
                    <MenuGroup
                        key={group.labelKey}
                        group={group}
                        open={state.open === group.labelKey}
                        current={currentGroup?.labelKey === group.labelKey}
                        pinnedKeys={pinnedKeys}
                        onToggle={() =>
                            setState({
                                at: currentKey,
                                open: state.open === group.labelKey ? null : group.labelKey,
                            })
                        }
                        onTogglePin={togglePin}
                        onNavigate={onNavigate}
                    />
                );
            })}
        </ul>
    );
}
