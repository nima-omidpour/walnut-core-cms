import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import {
    FilePlus2,
    FileText,
    Image,
    LogOut,
    Moon,
    Newspaper,
    Search,
    Sun,
    UserRound,
    type LucideIcon,
} from 'lucide-react';
import { useEffect, useId, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { logout } from '../../features/auth/api';
import { typeIcon, useContentTypes } from '../../features/content-types/api';
import { API_BASE, http } from '../../lib/http';
import { normalizeSearch } from '../../lib/search';
import { cn } from '../../lib/utils';
import type { ApiPage } from '../../types/api';
import type { CurrentUserData, EntrySummaryData, MediaData } from '../../types/generated';
import { useTheme } from '../theme-provider';
import { navKey, visibleNav } from './nav';
import { RememberOpener, useReturnFocus } from '../ui/return-focus';

type Command = {
    id: string;
    group: 'actions' | 'goTo' | 'content' | 'media';
    label: string;
    /** A short note after the label (the kind of content). */
    hint?: string;
    icon: LucideIcon;
    run: () => void | Promise<void>;
};

export { normalizeSearch };

/**
 * Ctrl+K command search (docs/05): jump to any screen the user may open, run an action, or find
 * an entry, page or file by typing two letters or more (task 1.21; the server searches, and
 * only what the user's permissions allow is asked for).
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
    const { remember, onCloseAutoFocus } = useReturnFocus();

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="modal-overlay fixed inset-0 z-50 bg-black/45" />
                <DialogPrimitive.Content
                    onCloseAutoFocus={onCloseAutoFocus}
                    aria-describedby={undefined}
                    className="modal-panel fixed start-1/2 top-24 z-50 w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-2xl border bg-popover text-popover-foreground shadow-2xl ltr:-translate-x-1/2 rtl:translate-x-1/2"
                >
                    <RememberOpener {...remember} />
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
    const typed = useDebounced(query.trim(), 250);
    const searching = typed.length >= 2;
    const contentTypes = useContentTypes(user.permissions.includes('content.view'));
    const found = useContentSearch(typed, searching, user);

    const commands: Command[] = [
        ...visibleNav(user, contentTypes).flatMap((group) =>
            group.items.map<Command>((item) => ({
                id: `go:${navKey(item)}`,
                group: 'goTo',
                label: item.label ?? t(item.labelKey),
                icon: item.icon,
                run: () => navigate({ to: item.to, params: item.params as never }),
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
            ? [
                  ...(['post', 'page'] as const).map((type) => ({
                      type,
                      label: t(`entries.new.${type}`),
                  })),
                  ...contentTypes
                      .filter((type) => !type.built_in)
                      .map((type) => ({
                          type: type.name,
                          label: t('entries.new.typed', { label: type.singular_label }),
                      })),
              ].map<Command>(({ type, label }) => ({
                  id: `action:new-${type}`,
                  group: 'actions',
                  label,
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
    // Screens and actions are filtered here; content and files were already searched by the server.
    const results = [
        ...commands.filter((command) => normalizeSearch(command.label).includes(needle)),
        ...found.map<Command>((result) => ({
            ...result,
            run: () => {
                if (result.group === 'content') {
                    return navigate({
                        to: '/entries/$entryId',
                        params: { entryId: result.id.slice('entry:'.length) },
                    });
                }
                return navigate({ to: '/media' });
            },
        })),
    ];
    const groups = (['goTo', 'actions', 'content', 'media'] as const)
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
                <DialogPrimitive.Close
                    aria-label={`${t('common.close')} (Esc)`}
                    className="group flex min-h-11 items-center rounded-md focus-visible:outline-none"
                >
                    <span className="rounded-md border bg-muted px-2 py-0.5 text-xs text-secondary-foreground group-focus-visible:ring-2 group-focus-visible:ring-ring">
                        Esc
                    </span>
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
                                    <span className="min-w-0 flex-1 truncate">{command.label}</span>
                                    {command.hint !== undefined && (
                                        <span className="shrink-0 text-xs text-muted-foreground">
                                            {command.hint}
                                        </span>
                                    )}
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

/** The value after it stopped changing for `delay` ms, so typing does not search on every key. */
function useDebounced(value: string, delay: number): string {
    const [debounced, setDebounced] = useState(value);
    useEffect(() => {
        const timer = setTimeout(() => setDebounced(value), delay);
        return () => clearTimeout(timer);
    }, [value, delay]);

    return debounced;
}

type FoundCommand = Omit<Command, 'run'>;

/**
 * Entries and media matching the text, five of each, for the permissions the user holds. The
 * title and file name are user text; React escapes them.
 */
function useContentSearch(text: string, enabled: boolean, user: CurrentUserData): FoundCommand[] {
    const { t } = useTranslation();
    const contentTypes = useContentTypes(user.permissions.includes('content.view'));
    const entries = useQuery({
        queryKey: ['palette', 'entries', text],
        enabled: enabled && user.permissions.includes('content.view'),
        retry: false,
        staleTime: 30_000,
        queryFn: async () =>
            (
                await http.get<ApiPage<EntrySummaryData>>(`${API_BASE}/entries`, {
                    params: { 'filter[search]': text, 'page[size]': 5 },
                })
            ).data.data,
    });
    const media = useQuery({
        queryKey: ['palette', 'media', text],
        enabled: enabled && user.permissions.includes('media.view'),
        retry: false,
        staleTime: 30_000,
        queryFn: async () =>
            (
                await http.get<ApiPage<MediaData>>(`${API_BASE}/media`, {
                    params: { 'filter[search]': text, 'page[size]': 5 },
                })
            ).data.data,
    });

    if (!enabled) {
        return [];
    }

    return [
        ...(entries.data ?? []).map<FoundCommand>((entry) => {
            const type = contentTypes.find((item) => item.name === entry.type);
            return {
                id: `entry:${entry.id}`,
                group: 'content',
                label: entry.title,
                hint: t(`dashboard.type.${entry.type}`, {
                    defaultValue: type?.singular_label ?? entry.type,
                }),
                icon:
                    entry.type === 'post'
                        ? Newspaper
                        : type !== undefined && !type.built_in
                          ? typeIcon(type.icon)
                          : FileText,
            };
        }),
        ...(media.data ?? []).map<FoundCommand>((file) => ({
            id: `media:${file.id}`,
            group: 'media',
            label: file.name,
            icon: Image,
        })),
    ];
}
