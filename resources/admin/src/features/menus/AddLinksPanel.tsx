import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useEffect, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { isSafeUrl } from '../../lib/safe-url';
import type { EntrySummaryData, Locale, MenuEntryData } from '../../types/generated';
import { EntryStatusBadge } from '../entries/EntryStatusBadge';
import { typeLabel } from '../content-types/api';
import { publicPath } from '../entries/public-path';
import { MENUS_KEY, searchEntries } from './api';
import { newItemId, type BuilderItem } from './menu-tree';

/** What the builder knows of a page or post picked from the search. */
export function toMenuEntry(entry: EntrySummaryData, now = Date.now()): MenuEntryData {
    return {
        id: entry.id,
        title: entry.title,
        type: entry.type,
        status: entry.status,
        published:
            entry.status === 'published' &&
            entry.published_at !== null &&
            new Date(entry.published_at).getTime() <= now,
        trashed: entry.deleted_at !== null,
        path: publicPath(entry.type, entry.slug, entry.locale),
    };
}

/**
 * The start-side panel of the builder: pick pages and posts, or type a custom link. Picked
 * links are added to the end of the menu, at the top level.
 */
export function AddLinksPanel({
    locale,
    canSearchEntries,
    disabled,
    onAdd,
}: {
    /** The menu's language: only entries in it are offered. */
    locale: Locale;
    canSearchEntries: boolean;
    disabled: boolean;
    onAdd: (items: BuilderItem[]) => void;
}) {
    return (
        <div className="space-y-4">
            {canSearchEntries && <EntryPicker locale={locale} disabled={disabled} onAdd={onAdd} />}
            <CustomLinkForm disabled={disabled} onAdd={onAdd} />
        </div>
    );
}

function EntryPicker({
    locale,
    disabled,
    onAdd,
}: {
    locale: Locale;
    disabled: boolean;
    onAdd: (items: BuilderItem[]) => void;
}) {
    const { t } = useTranslation();
    const [draft, setDraft] = useState('');
    const [search, setSearch] = useState('');
    const [chosen, setChosen] = useState<Map<number, EntrySummaryData>>(new Map());

    useEffect(() => {
        const timer = setTimeout(() => setSearch(draft), 300);
        return () => clearTimeout(timer);
    }, [draft]);

    const results = useQuery({
        queryKey: [...MENUS_KEY, 'entry-search', locale, search],
        queryFn: () => searchEntries(search, locale),
        placeholderData: keepPreviousData,
        retry: false,
    });

    const toggle = (entry: EntrySummaryData) =>
        setChosen((current) => {
            const next = new Map(current);
            if (next.has(entry.id)) {
                next.delete(entry.id);
            } else {
                next.set(entry.id, entry);
            }
            return next;
        });

    const add = () => {
        onAdd(
            [...chosen.values()].map((entry) => ({
                id: newItemId(),
                parent_id: null,
                depth: 0,
                label: entry.title,
                type: 'entry',
                entry: toMenuEntry(entry),
                url: '',
                new_tab: false,
            })),
        );
        setChosen(new Map());
    };

    return (
        <section
            aria-labelledby="menu-add-entries"
            className="space-y-2 rounded-lg border bg-card p-3"
        >
            <h2 id="menu-add-entries" className="text-sm font-semibold">
                {t('menus.add.entries')}
            </h2>
            <Input
                type="search"
                value={draft}
                onChange={(event) => setDraft(event.target.value)}
                aria-label={t('menus.add.search')}
                placeholder={t('menus.add.search')}
            />
            {results.isPending ? (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('table.loading')}
                </p>
            ) : results.isError ? (
                <p role="alert" className="text-sm text-destructive">
                    {t('table.error')}
                </p>
            ) : results.data.length === 0 ? (
                <p className="text-sm text-muted-foreground">{t('table.emptyFiltered')}</p>
            ) : (
                <ul className="max-h-72 space-y-0.5 overflow-y-auto">
                    {results.data.map((entry) => (
                        <li key={entry.id}>
                            <label className="flex min-h-9 cursor-pointer items-center gap-2 rounded-md px-1 text-sm hover:bg-accent/60">
                                <Checkbox
                                    checked={chosen.has(entry.id)}
                                    onChange={() => toggle(entry)}
                                    disabled={disabled}
                                />
                                <span className="min-w-0 flex-1 truncate">{entry.title}</span>
                                <span className="shrink-0 text-xs text-muted-foreground">
                                    {t(`menus.item.types.${entry.type}`, {
                                        defaultValue: typeLabel(entry.type),
                                    })}
                                </span>
                                {entry.status !== 'published' && (
                                    <EntryStatusBadge status={entry.status} className="shrink-0" />
                                )}
                            </label>
                        </li>
                    ))}
                </ul>
            )}
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="w-full"
                disabled={disabled || chosen.size === 0}
                onClick={add}
            >
                {t('menus.add.addToMenu')}
            </Button>
        </section>
    );
}

function CustomLinkForm({
    disabled,
    onAdd,
}: {
    disabled: boolean;
    onAdd: (items: BuilderItem[]) => void;
}) {
    const { t } = useTranslation();
    const [url, setUrl] = useState('');
    const [label, setLabel] = useState('');
    const [errors, setErrors] = useState<{ url?: string; label?: string }>({});

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const found: { url?: string; label?: string } = {};
        if (!isSafeUrl(url.trim())) {
            found.url = t('menus.item.badUrl');
        }
        if (label.trim() === '') {
            found.label = t('menus.item.labelRequired');
        }
        setErrors(found);
        if (found.url !== undefined || found.label !== undefined) {
            return;
        }
        onAdd([
            {
                id: newItemId(),
                parent_id: null,
                depth: 0,
                label: label.trim(),
                type: 'url',
                entry: null,
                url: url.trim(),
                new_tab: false,
            },
        ]);
        setUrl('');
        setLabel('');
    };

    return (
        <section aria-labelledby="menu-add-link" className="rounded-lg border bg-card p-3">
            <h2 id="menu-add-link" className="mb-2 text-sm font-semibold">
                {t('menus.add.custom')}
            </h2>
            <form onSubmit={submit} className="space-y-2" noValidate>
                <div className="space-y-1">
                    <label htmlFor="menu-link-url" className="block text-sm">
                        {t('menus.item.url')}
                    </label>
                    <Input
                        id="menu-link-url"
                        dir="ltr"
                        value={url}
                        placeholder="https://"
                        maxLength={2048}
                        aria-invalid={errors.url !== undefined}
                        aria-describedby={
                            errors.url !== undefined ? 'menu-link-url-error' : undefined
                        }
                        onChange={(event) => setUrl(event.target.value)}
                    />
                    {errors.url !== undefined && (
                        <p
                            id="menu-link-url-error"
                            role="alert"
                            className="text-xs text-destructive"
                        >
                            {errors.url}
                        </p>
                    )}
                </div>
                <div className="space-y-1">
                    <label htmlFor="menu-link-label" className="block text-sm">
                        {t('menus.item.label')}
                    </label>
                    <Input
                        id="menu-link-label"
                        value={label}
                        maxLength={150}
                        aria-invalid={errors.label !== undefined}
                        aria-describedby={
                            errors.label !== undefined ? 'menu-link-label-error' : undefined
                        }
                        onChange={(event) => setLabel(event.target.value)}
                    />
                    {errors.label !== undefined && (
                        <p
                            id="menu-link-label-error"
                            role="alert"
                            className="text-xs text-destructive"
                        >
                            {errors.label}
                        </p>
                    )}
                </div>
                <Button
                    type="submit"
                    variant="outline"
                    size="sm"
                    className="w-full"
                    disabled={disabled}
                >
                    {t('menus.add.addToMenu')}
                </Button>
            </form>
        </section>
    );
}
