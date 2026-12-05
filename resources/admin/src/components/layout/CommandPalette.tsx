import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { FilePlus2, LogOut, Moon, Search, Sun, UserRound, type LucideIcon } from 'lucide-react';
import { useId, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { logout } from '../../features/auth/api';
import { normalizeSearch } from '../../lib/search';
import { cn } from '../../lib/utils';
import type { CurrentUserData } from '../../types/generated';
import { useTheme } from '../theme-provider';
import { visibleNav } from './nav';

type Command = {
    id: string;
    group: 'actions' | 'goTo';
    label: string;
    icon: LucideIcon;
    run: () => void | Promise<void>;
};

export { normalizeSearch };

/**
 * Ctrl+K command search (docs/05): jump to any screen the user may open, or run an action.
 * Content search (entries, pages, media) joins it in task 1.21.
 */
export function CommandPalette({
    open,
    onOpenChange,
    user,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    user: CurrentUserData;
}) {
    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/45" />
                <DialogPrimitive.Content
                    aria-describedby={undefined}
                    className="fixed start-1/2 top-24 z-50 w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-2xl border bg-popover text-popover-foreground shadow-2xl ltr:-translate-x-1/2 rtl:translate-x-1/2"
                >
                    {/* Mounted only while open, so every opening starts with an empty search. */}
                    <PaletteBody user={user} close={() => onOpenChange(false)} />
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}

function PaletteBody({ user, close }: { user: CurrentUserData; close: () => void }) {
    const { t } = useTranslation();
    const navigate = useNavigate();
    const queryClient = useQueryClient();
    const { resolvedTheme, toggleTheme } = useTheme();
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const listId = useId();

    const commands: Command[] = [
        ...visibleNav(user).flatMap((group) =>
            group.items.map<Command>((item) => ({
                id: `go:${item.to}`,
                group: 'goTo',
                label: t(item.labelKey),
                icon: item.icon,
                run: () => navigate({ to: item.to }),
            })),
        ),
        {
            id: 'go:/profile',
            group: 'goTo',
            label: t('profile.title'),
            icon: UserRound,
            run: () => navigate({ to: '/profile' }),
        },
        ...(user.permissions.includes('content.create')
            ? (['post', 'page'] as const).map<Command>((type) => ({
                  id: `action:new-${type}`,
                  group: 'actions',
                  label: t(`entries.new.${type}`),
                  icon: FilePlus2,
                  run: () =>
                      navigate({
                          to: '/entries/$entryId',
                          params: { entryId: 'new' },
                          search: { type },
                      }),
              }))
            : []),
        {
            id: 'action:theme',
            group: 'actions',
            label: resolvedTheme === 'dark' ? t('theme.toLight') : t('theme.toDark'),
            icon: resolvedTheme === 'dark' ? Sun : Moon,
            run: toggleTheme,
        },
        {
            id: 'action:logout',
            group: 'actions',
            label: t('auth.logout'),
            icon: LogOut,
            run: async () => {
                await logout(queryClient);
                await navigate({ to: '/login' });
            },
        },
    ];

    const needle = normalizeSearch(query);
    const results = commands.filter((command) => normalizeSearch(command.label).includes(needle));
    const groups = (['goTo', 'actions'] as const)
        .map((group) => ({ group, items: results.filter((command) => command.group === group) }))
        .filter((section) => section.items.length > 0);
    // The order on screen, so arrow keys follow what the user sees.
    const ordered = groups.flatMap((section) => section.items);
    const current = Math.min(active, Math.max(ordered.length - 1, 0));
    const optionId = (command: Command) => `${listId}-${command.id}`;

    function choose(command: Command | undefined) {
        if (command === undefined) {
            return;
        }
        close();
        void command.run();
    }

    function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
        if (ordered.length === 0) {
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((current + 1) % ordered.length);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((current - 1 + ordered.length) % ordered.length);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            choose(ordered[current]);
        }
    }

    return (
        <>
            <DialogPrimitive.Title className="sr-only">{t('palette.title')}</DialogPrimitive.Title>
            <div className="flex items-center gap-2.5 border-b px-4">
                <Search className="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                <input
                    role="combobox"
                    aria-expanded="true"
                    aria-controls={listId}
                    aria-autocomplete="list"
                    aria-activedescendant={
                        ordered[current] ? optionId(ordered[current]) : undefined
                    }
                    aria-label={t('palette.title')}
                    placeholder={t('palette.placeholder')}
                    value={query}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setActive(0);
                    }}
                    onKeyDown={onKeyDown}
                    className="min-h-14 flex-1 bg-transparent text-[15px] outline-none placeholder:text-muted-foreground"
                />
                <DialogPrimitive.Close className="rounded-md border bg-muted px-2 py-0.5 text-xs text-secondary-foreground">
                    Esc
                </DialogPrimitive.Close>
            </div>
            <div
                id={listId}
                role="listbox"
                aria-label={t('palette.title')}
                className="max-h-96 overflow-y-auto p-2"
            >
                {groups.map((section) => (
                    <div
                        key={section.group}
                        role="group"
                        aria-label={t(`palette.${section.group}`)}
                        className="py-1.5"
                    >
                        <p aria-hidden="true" className="px-2.5 py-1 text-xs text-muted-foreground">
                            {t(`palette.${section.group}`)}
                        </p>
                        {section.items.map((command) => {
                            const selected = ordered[current]?.id === command.id;
                            return (
                                <div
                                    key={command.id}
                                    id={optionId(command)}
                                    role="option"
                                    aria-selected={selected}
                                    onMouseMove={() => setActive(ordered.indexOf(command))}
                                    onClick={() => choose(command)}
                                    className={cn(
                                        'flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg px-2.5 text-sm',
                                        selected && 'bg-accent text-accent-foreground',
                                    )}
                                >
                                    <command.icon
                                        className="size-[18px] text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    {command.label}
                                </div>
                            );
                        })}
                    </div>
                ))}
                {ordered.length === 0 && (
                    <p
                        role="status"
                        className="px-2.5 py-6 text-center text-sm text-muted-foreground"
                    >
                        {t('palette.empty')}
                    </p>
                )}
            </div>
            <div className="flex flex-wrap gap-4 border-t px-4 py-2.5 text-xs text-muted-foreground">
                <span>{t('palette.hintMove')}</span>
                <span>{t('palette.hintOpen')}</span>
                <span>{t('palette.hintClose')}</span>
            </div>
        </>
    );
}
