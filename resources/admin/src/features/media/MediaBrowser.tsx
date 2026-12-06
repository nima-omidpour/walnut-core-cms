import { Check, CheckSquare, LayoutGrid, List, Trash2, X } from 'lucide-react';
import { useCallback, useMemo, useRef, useState } from 'react';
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

/** Select mode (library page only): the ticked files and what the selection header can do. */
export type MediaSelection = {
    checked: ReadonlySet<number>;
    /** How many of the ticked files the person may delete. */
    deletable: number;
    onToggle: (media: MediaData) => void;
    onTogglePage: (items: MediaData[], select: boolean) => void;
    onDelete: () => void;
    onCancel: () => void;
};

/** How long a press must last to start select mode, as on a phone's photo gallery. */
const LONG_PRESS_MS = 450;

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
    selection,
    onStartSelect,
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
    /** Set while in select mode: a tap ticks a file and the selection header replaces the filters. */
    selection?: MediaSelection;
    /** Shows a "Select" button and lets a long press start select mode with that file ticked. */
    onStartSelect?: (first?: MediaData) => void;
    enabled?: boolean;
}) {
    const { t, i18n } = useTranslation();
    const page = useMediaPage(state, enabled);
    const months = useMemo(() => recentMonths(12, i18n.language), [i18n.language]);
    const items = page.data?.data ?? [];
    const filtered = Object.keys(state.filters).some((key) => key !== 'folder');
    const tickedOnPage =
        selection === undefined ? 0 : items.filter((i) => selection.checked.has(i.id)).length;
    const allTicked = items.length > 0 && tickedOnPage === items.length;

    // Long press: a timer starts on pointer down; if it fires, select mode starts and the click
    // that follows the release is swallowed so it does not untick the file again.
    const pressTimer = useRef<number | null>(null);
    const longPressed = useRef(false);
    const cancelPress = () => {
        if (pressTimer.current !== null) {
            window.clearTimeout(pressTimer.current);
            pressTimer.current = null;
        }
    };
    const pressHandlers = (item: MediaData) =>
        selection !== undefined || onStartSelect === undefined
            ? {}
            : {
                  onPointerDown: () => {
                      longPressed.current = false;
                      cancelPress();
                      pressTimer.current = window.setTimeout(() => {
                          longPressed.current = true;
                          onStartSelect(item);
                      }, LONG_PRESS_MS);
                  },
                  onPointerUp: cancelPress,
                  onPointerLeave: cancelPress,
                  onPointerCancel: cancelPress,
              };
    const click = (item: MediaData) => {
        if (longPressed.current) {
            longPressed.current = false;
            return;
        }
        if (selection !== undefined) {
            selection.onToggle(item);
        } else {
            onItemClick(item);
        }
    };
    const setSearch = useCallback((value: string) => actions.setFilter('search', value), [actions]);

    return (
        <div className="space-y-3">
            {selection !== undefined ? (
                <div
                    role="toolbar"
                    aria-label={t('media.bulk.label')}
                    className="sticky top-16 z-20 flex min-h-12 items-center gap-1 rounded-xl border border-primary/30 bg-highlight px-1.5 py-1 text-highlight-foreground shadow-sm md:top-2"
                >
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label={t('media.bulk.cancel')}
                        title={t('media.bulk.cancel')}
                        onClick={selection.onCancel}
                        className="hover:bg-primary/10"
                    >
                        <X className="size-5" aria-hidden="true" />
                    </Button>
                    <span aria-live="polite" className="min-w-0 truncate text-sm font-semibold">
                        {selection.checked.size === 0
                            ? t('media.bulk.hint')
                            : t('media.bulk.count', {
                                  count: displayDigits(selection.checked.size, i18n.language),
                              })}
                    </span>
                    <div className="ms-auto flex shrink-0 items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            disabled={items.length === 0}
                            onClick={() => selection.onTogglePage(items, !allTicked)}
                            className="hover:bg-primary/10"
                        >
                            {allTicked ? t('media.bulk.none') : t('media.bulk.all')}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            disabled={selection.deletable === 0}
                            aria-label={t('media.bulk.delete')}
                            onClick={selection.onDelete}
                        >
                            <Trash2 className="size-4" aria-hidden="true" />
                            <span className="hidden sm:inline">{t('media.bulk.delete')}</span>
                        </Button>
                    </div>
                </div>
            ) : (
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
                    {onStartSelect !== undefined && (
                        <Button
                            type="button"
                            variant="outline"
                            title={t('media.bulk.selectHint')}
                            onClick={() => onStartSelect()}
                        >
                            <CheckSquare className="size-4" aria-hidden="true" />
                            {t('media.bulk.select')}
                        </Button>
                    )}
                </div>
            )}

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
                    <ul className="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-3">
                        {items.map((item) => {
                            const active = selected.has(item.id);
                            const ticked = selection?.checked.has(item.id) === true;
                            return (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        aria-pressed={selection !== undefined ? ticked : active}
                                        aria-label={
                                            selection !== undefined
                                                ? t('media.bulk.tick', { name: item.name })
                                                : selectionLabel(item)
                                        }
                                        onClick={() => click(item)}
                                        {...pressHandlers(item)}
                                        className={cn(
                                            'group relative block w-full touch-manipulation overflow-hidden rounded-lg border bg-card text-start transition-colors select-none [-webkit-touch-callout:none] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                            selection === undefined &&
                                                active &&
                                                'border-primary ring-2 ring-primary',
                                            ticked && 'border-primary bg-highlight',
                                        )}
                                    >
                                        <span
                                            className={cn(
                                                'block overflow-hidden transition-transform duration-200 ease-out',
                                                ticked && 'scale-[0.86] rounded-md',
                                            )}
                                        >
                                            <MediaThumb media={item} className="aspect-square" />
                                        </span>
                                        <span
                                            dir="auto"
                                            className="block truncate px-2 py-1.5 text-xs"
                                        >
                                            {item.name}
                                        </span>
                                        {selection !== undefined ? (
                                            <span
                                                aria-hidden="true"
                                                className={cn(
                                                    'absolute start-2 top-2 flex size-6 items-center justify-center rounded-full border-2 shadow-sm transition-all duration-150',
                                                    ticked
                                                        ? 'scale-100 border-primary bg-primary text-primary-foreground'
                                                        : 'border-white bg-black/25',
                                                )}
                                            >
                                                {ticked && <Check className="size-4" />}
                                            </span>
                                        ) : (
                                            active && (
                                                <span className="absolute end-1.5 top-1.5 flex size-6 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                                    <Check className="size-4" aria-hidden="true" />
                                                </span>
                                            )
                                        )}
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                </>
            ) : (
                <Table>
                    <TableHeader>
                        <TableRow>
                            {selection !== undefined && (
                                <TableHead className="w-10">
                                    <Checkbox
                                        aria-label={t('table.selectAll')}
                                        checked={allTicked}
                                        indeterminate={tickedOnPage > 0 && !allTicked}
                                        onChange={() => selection.onTogglePage(items, !allTicked)}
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
                            const ticked = selection?.checked.has(item.id) === true;
                            return (
                                <TableRow
                                    key={item.id}
                                    aria-selected={selection !== undefined ? ticked : active}
                                    // The whole row opens the details (or ticks it in select mode);
                                    // the name button below is the keyboard route and bubbles here.
                                    onClick={() => click(item)}
                                    {...pressHandlers(item)}
                                    className={cn(
                                        'cursor-pointer select-none',
                                        (selection !== undefined ? ticked : active) &&
                                            'bg-highlight hover:bg-highlight',
                                    )}
                                >
                                    {selection !== undefined && (
                                        <TableCell onClick={(event) => event.stopPropagation()}>
                                            <Checkbox
                                                aria-label={t('table.selectRow')}
                                                checked={ticked}
                                                onChange={() => selection.onToggle(item)}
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
