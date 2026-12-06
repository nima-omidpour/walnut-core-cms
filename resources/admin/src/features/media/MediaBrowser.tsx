import { Check, LayoutGrid, List } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '../../components/ui/table';
import { displayDigits } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import { cn } from '../../lib/utils';
import type { MediaData } from '../../types/generated';
import { Pagination, TextFilter } from '../table/DataTable';
import type { TableState } from '../table/table-state';
import type { TableActions } from '../table/use-server-table';
import { useMediaPage } from './api';
import { formatBytes, recentMonths } from './format';
import { MediaThumb } from './MediaThumb';

/** The filters the library understands (docs/04): search, kind, Jalali month and folder. */
export const MEDIA_FILTERS = ['search', 'kind', 'month', 'folder'] as const;

export type MediaView = 'grid' | 'list';

const KINDS = ['image', 'video', 'audio', 'document'] as const;
const SORTS = ['-created_at', 'created_at', 'name', '-size'] as const;
const ALL = 'all';
const VIEW_KEY = 'walnut.media.view';

/** The grid or list choice, remembered in this browser. */
export function useMediaView(): [MediaView, (view: MediaView) => void] {
    const [view, setView] = useState<MediaView>(() => {
        try {
            return localStorage.getItem(VIEW_KEY) === 'list' ? 'list' : 'grid';
        } catch {
            return 'grid';
        }
    });
    const change = useCallback((next: MediaView) => {
        setView(next);
        try {
            localStorage.setItem(VIEW_KEY, next);
        } catch {
            // Private mode: the choice lasts until the page closes.
        }
    }, []);
    return [view, change];
}

/**
 * Files of the library with the filter bar, a grid or list view and pagination. The page and
 * the picker dialog both use it: the page keeps the table state in the URL, the picker in itself.
 * `selected` marks the chosen files; clicking a file calls `onItemClick`.
 */
export function MediaBrowser({
    state,
    actions,
    view,
    onViewChange,
    selected,
    onItemClick,
    selectionLabel,
    selecting = false,
    checked,
    onToggle,
    onTogglePage,
    enabled = true,
}: {
    state: TableState;
    actions: TableActions;
    view: MediaView;
    onViewChange: (view: MediaView) => void;
    selected: ReadonlySet<number>;
    onItemClick: (media: MediaData) => void;
    /** The accessible name of a file's button, such as "Show details of {{name}}". */
    selectionLabel: (media: MediaData) => string;
    /** Selection mode (library page only): checkboxes show and a click ticks a file. */
    selecting?: boolean;
    /** The ticked files: the ticked files, one toggle, and "all on this page". */
    checked?: ReadonlySet<number>;
    onToggle?: (media: MediaData) => void;
    onTogglePage?: (items: MediaData[], select: boolean) => void;
    enabled?: boolean;
}) {
    const { t, i18n } = useTranslation();
    const page = useMediaPage(state, enabled);
    const months = useMemo(() => recentMonths(12, i18n.language), [i18n.language]);
    const items = page.data?.data ?? [];
    const filtered = Object.keys(state.filters).some((key) => key !== 'folder');
    const bulk =
        selecting && checked !== undefined && onToggle !== undefined && onTogglePage !== undefined;
    const tickedOnPage = checked === undefined ? 0 : items.filter((i) => checked.has(i.id)).length;
    const allTicked = items.length > 0 && tickedOnPage === items.length;
    const setSearch = useCallback((value: string) => actions.setFilter('search', value), [actions]);

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-2">
                <TextFilter
                    label={t('media.filters.search')}
                    value={state.filters.search ?? ''}
                    onChange={setSearch}
                />
                <div className="w-36">
                    <Select
                        value={state.filters.kind ?? ALL}
                        onValueChange={(value) =>
                            actions.setFilter('kind', value === ALL ? '' : value)
                        }
                    >
                        <SelectTrigger aria-label={t('media.filters.kind')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>{t('media.filters.allKinds')}</SelectItem>
                            {KINDS.map((kind) => (
                                <SelectItem key={kind} value={kind}>
                                    {t(`media.kinds.${kind}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <div className="w-40">
                    <Select
                        value={state.filters.month ?? ALL}
                        onValueChange={(value) =>
                            actions.setFilter('month', value === ALL ? '' : value)
                        }
                    >
                        <SelectTrigger aria-label={t('media.filters.month')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>{t('media.filters.allMonths')}</SelectItem>
                            {months.map((month) => (
                                <SelectItem key={month.value} value={month.value}>
                                    {month.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <div className="w-40">
                    <Select
                        value={state.sort ?? SORTS[0]}
                        // The default order (newest first) needs no sort parameter.
                        onValueChange={(value) =>
                            actions.setSort(value === SORTS[0] ? null : value)
                        }
                    >
                        <SelectTrigger aria-label={t('media.filters.sort')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {SORTS.map((sort) => (
                                <SelectItem key={sort} value={sort}>
                                    {t(`media.sorts.${sort.replace(/^-/, 'desc_')}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                {filtered && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => actions.clearFilters(['folder'])}
                    >
                        {t('table.clearFilters')}
                    </Button>
                )}
                <div
                    role="group"
                    aria-label={t('media.view.label')}
                    className="ms-auto flex rounded-lg border p-0.5"
                >
                    <Button
                        type="button"
                        variant={view === 'grid' ? 'secondary' : 'ghost'}
                        size="icon"
                        aria-pressed={view === 'grid'}
                        aria-label={t('media.view.grid')}
                        title={t('media.view.grid')}
                        onClick={() => onViewChange('grid')}
                    >
                        <LayoutGrid className="size-4" aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant={view === 'list' ? 'secondary' : 'ghost'}
                        size="icon"
                        aria-pressed={view === 'list'}
                        aria-label={t('media.view.list')}
                        title={t('media.view.list')}
                        onClick={() => onViewChange('list')}
                    >
                        <List className="size-4" aria-hidden="true" />
                    </Button>
                </div>
            </div>

            {page.isPending ? (
                <p role="status" className="py-10 text-center text-sm text-muted-foreground">
                    {t('table.loading')}
                </p>
            ) : page.isError ? (
                <div role="alert" className="space-y-2 py-10 text-center text-sm">
                    <p className="text-destructive">{t('table.error')}</p>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => void page.refetch()}
                    >
                        {t('table.retry')}
                    </Button>
                </div>
            ) : items.length === 0 ? (
                <p className="py-10 text-center text-sm text-muted-foreground">
                    {filtered ? t('table.emptyFiltered') : t('media.empty')}
                </p>
            ) : view === 'grid' ? (
                <>
                    {bulk && (
                        <label className="mb-3 flex w-fit items-center gap-2 text-sm">
                            <Checkbox
                                checked={allTicked}
                                indeterminate={tickedOnPage > 0 && !allTicked}
                                onChange={() => onTogglePage(items, !allTicked)}
                            />
                            {t('table.selectAll')}
                        </label>
                    )}
                    <ul className="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-3">
                        {items.map((item) => {
                            const active = selected.has(item.id);
                            return (
                                <li key={item.id} className="relative">
                                    <button
                                        type="button"
                                        aria-pressed={active}
                                        aria-label={selectionLabel(item)}
                                        onClick={() => onItemClick(item)}
                                        className={cn(
                                            'group relative block w-full overflow-hidden rounded-lg border bg-card text-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                            active && 'border-primary ring-2 ring-primary',
                                        )}
                                    >
                                        <MediaThumb media={item} className="aspect-square" />
                                        <span
                                            dir="auto"
                                            className="block truncate px-2 py-1.5 text-xs"
                                        >
                                            {item.name}
                                        </span>
                                        {active && (
                                            <span className="absolute end-1.5 top-1.5 flex size-6 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                                <Check className="size-4" aria-hidden="true" />
                                            </span>
                                        )}
                                    </button>
                                    {bulk && (
                                        <Checkbox
                                            aria-label={t('table.selectRow')}
                                            checked={checked.has(item.id)}
                                            onChange={() => onToggle(item)}
                                            className="absolute start-1.5 top-1.5 size-5 bg-background"
                                        />
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </>
            ) : (
                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                {bulk && (
                                    <TableHead className="w-10">
                                        <Checkbox
                                            aria-label={t('table.selectAll')}
                                            checked={allTicked}
                                            indeterminate={tickedOnPage > 0 && !allTicked}
                                            onChange={() => onTogglePage(items, !allTicked)}
                                        />
                                    </TableHead>
                                )}
                                <TableHead className="w-14">
                                    <span className="sr-only">{t('media.list.preview')}</span>
                                </TableHead>
                                <TableHead>{t('media.details.name')}</TableHead>
                                <TableHead>{t('media.details.type')}</TableHead>
                                <TableHead>{t('media.details.size')}</TableHead>
                                <TableHead>{t('media.details.dimensions')}</TableHead>
                                <TableHead>{t('media.details.uploaded')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {items.map((item) => {
                                const active = selected.has(item.id);
                                return (
                                    <TableRow
                                        key={item.id}
                                        aria-selected={active}
                                        // The whole row opens the details; the name button below is
                                        // the keyboard route and its click bubbles up to here.
                                        onClick={() => onItemClick(item)}
                                        className={cn('cursor-pointer', active && 'bg-accent')}
                                    >
                                        {bulk && (
                                            <TableCell onClick={(event) => event.stopPropagation()}>
                                                <Checkbox
                                                    aria-label={t('table.selectRow')}
                                                    checked={checked.has(item.id)}
                                                    onChange={() => onToggle(item)}
                                                />
                                            </TableCell>
                                        )}
                                        <TableCell>
                                            <div className="size-10 overflow-hidden rounded">
                                                <MediaThumb
                                                    media={item}
                                                    className="[&_span]:hidden [&_svg]:size-5"
                                                />
                                            </div>
                                        </TableCell>
                                        <TableCell className="max-w-72">
                                            <button
                                                type="button"
                                                aria-pressed={active}
                                                aria-label={selectionLabel(item)}
                                                className="block max-w-full truncate text-start font-medium hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                                dir="auto"
                                            >
                                                {item.name}
                                            </button>
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {t(`media.kinds.${item.kind}`)}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {formatBytes(item.size, i18n.language)}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {item.width !== null && item.height !== null
                                                ? displayDigits(
                                                      `${item.width} × ${item.height}`,
                                                      i18n.language,
                                                  )
                                                : '—'}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {item.created_at === null
                                                ? '—'
                                                : formatDate(item.created_at, i18n.language)}
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                </div>
            )}

            {page.data !== undefined && page.data.meta.total > 0 && (
                <Pagination
                    page={state.page}
                    lastPage={page.data.meta.last_page}
                    total={page.data.meta.total}
                    size={state.size}
                    onPage={actions.setPage}
                    onSize={actions.setSize}
                />
            )}
        </div>
    );
}
