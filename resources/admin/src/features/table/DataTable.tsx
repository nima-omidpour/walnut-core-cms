import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useId, useMemo, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import {
    createColumnHelper,
    tableFeatures,
    useTable,
    type ColumnDef,
    type RowData,
} from '@tanstack/react-table';
import { useDirection } from '../../components/direction-provider';
import { Button, type ButtonProps } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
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
    TableCaption,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '../../components/ui/table';
import { displayDigits } from '../../lib/digits';
import { onTabListKeyDown } from '../../lib/tab-keys';
import { cn } from '../../lib/utils';
import { PAGE_SIZES, sortDirection } from './table-state';
import type { ServerTable } from './use-server-table';

/** What a column may carry besides TanStack's own options. */
export type DataColumnMeta = {
    /** The API sort key. Columns without one are not sortable. */
    sortKey?: string;
    className?: string;
};

export const dataTableFeatures = tableFeatures({ columnMeta: {} as DataColumnMeta });
export type DataTableFeatures = typeof dataTableFeatures;
export type DataColumn<T extends RowData> = ColumnDef<DataTableFeatures, T>;

/** `const columns = columnHelper<User>().columns([...])` gives typed accessors with `meta`. */
export const dataColumnHelper = <T extends RowData>() => createColumnHelper<DataTableFeatures, T>();

export type FilterConfig =
    | { key: string; label: string; type: 'text' }
    | { key: string; label: string; type: 'select'; options: { value: string; label: string }[] };

/**
 * Status tabs above a list (docs/05): "All" plus one tab per value of one filter, such as
 * published / draft or active / inactive. The filter key must be in the table's filter keys.
 */
export type StatusTabs = {
    filterKey: string;
    /** Accessible name of the tab row, e.g. "User status". */
    label: string;
    options: { value: string; label: string }[];
};

export type BulkAction = {
    label: string;
    /** Receives the selected row ids. The selection is cleared when it resolves. */
    onRun: (ids: string[]) => void | Promise<void>;
    variant?: ButtonProps['variant'];
};

const NO_ROWS: never[] = [];
const NO_SELECTION: ReadonlySet<string> = new Set();
const ALL = '__all__';

export type DataTableProps<T extends RowData> = {
    table: ServerTable<T>;
    columns: DataColumn<T>[];
    getRowId: (row: T) => string;
    /** The table's accessible name, e.g. "Users". */
    caption: string;
    filters?: FilterConfig[];
    tabs?: StatusTabs;
    bulkActions?: BulkAction[];
    /** Shown above the table next to the filters. The page's primary action goes in PageHeader. */
    toolbar?: ReactNode;
    emptyMessage?: string;
};

export function DataTable<T extends RowData>({
    table: server,
    columns,
    getRowId,
    caption,
    filters = [],
    tabs,
    bulkActions = [],
    toolbar,
    emptyMessage,
}: DataTableProps<T>) {
    const { t, i18n } = useTranslation();
    const { state, actions, query, params, filtered: hasFilters } = server;
    const rows = query.data?.data ?? (NO_ROWS as T[]);
    const meta = query.data?.meta;
    const selectable = bulkActions.length > 0;

    const instance = useTable({
        features: dataTableFeatures,
        columns,
        data: rows,
        getRowId: (row) => getRowId(row),
    });

    const [running, setRunning] = useState(false);
    const tableId = useId();

    // The selection belongs to one request. A different page, sort or filter shows different rows,
    // so a selection made under another key is simply not used any more.
    const paramsKey = JSON.stringify(params);
    const [selection, setSelection] = useState<{ key: string; ids: ReadonlySet<string> }>({
        key: paramsKey,
        ids: new Set(),
    });
    const selected: ReadonlySet<string> =
        selection.key === paramsKey ? selection.ids : NO_SELECTION;
    const setSelected = (
        update: ReadonlySet<string> | ((current: ReadonlySet<string>) => ReadonlySet<string>),
    ) =>
        setSelection((current) => {
            const base = current.key === paramsKey ? current.ids : NO_SELECTION;
            return { key: paramsKey, ids: typeof update === 'function' ? update(base) : update };
        });

    const pageIds = useMemo(() => rows.map((row) => getRowId(row)), [rows, getRowId]);
    const selectedOnPage = pageIds.filter((id) => selected.has(id));
    const allSelected = pageIds.length > 0 && selectedOnPage.length === pageIds.length;

    function toggleRow(id: string) {
        setSelected((current) => {
            const next = new Set(current);
            if (!next.delete(id)) {
                next.add(id);
            }
            return next;
        });
    }

    function toggleAll() {
        setSelected(allSelected ? new Set() : new Set(pageIds));
    }

    async function run(action: BulkAction) {
        setRunning(true);
        try {
            await action.onRun([...selected]);
            setSelected(new Set());
        } finally {
            setRunning(false);
        }
    }

    const columnCount = columns.length + (selectable ? 1 : 0);
    const lastPage = meta?.last_page ?? 1;

    return (
        <div className="space-y-4">
            {tabs !== undefined && (
                <div
                    role="tablist"
                    aria-label={tabs.label}
                    onKeyDown={onTabListKeyDown}
                    className="flex flex-wrap gap-1 border-b"
                >
                    {[{ value: '', label: t('table.filterAll') }, ...tabs.options].map((tab) => {
                        const active = (state.filters[tabs.filterKey] ?? '') === tab.value;
                        return (
                            <button
                                key={tab.value}
                                type="button"
                                role="tab"
                                aria-selected={active}
                                tabIndex={active ? 0 : -1}
                                onClick={() => actions.setFilter(tabs.filterKey, tab.value)}
                                className={cn(
                                    '-mb-px min-h-11 border-b-2 px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    active
                                        ? 'border-primary font-semibold text-foreground'
                                        : 'border-transparent text-secondary-foreground hover:text-foreground',
                                )}
                            >
                                {tab.label}
                            </button>
                        );
                    })}
                </div>
            )}

            {/* Always there, so a screen reader hears what a filter, a sort or a selection did. */}
            <p aria-live="polite" className="sr-only">
                {selected.size > 0
                    ? t('table.announceSelected', { count: selected.size })
                    : meta === undefined || query.isFetching
                      ? ''
                      : t('table.announceTotal', { count: meta.total })}
            </p>

            {(filters.length > 0 || toolbar !== undefined) && (
                <div className="flex flex-wrap items-end gap-3">
                    {filters.map((filter) => (
                        <FilterControl
                            key={filter.key}
                            filter={filter}
                            value={state.filters[filter.key] ?? ''}
                            onChange={(value) => actions.setFilter(filter.key, value)}
                        />
                    ))}
                    {hasFilters && (
                        <Button variant="ghost" size="sm" onClick={() => actions.clearFilters()}>
                            {t('table.clearFilters')}
                        </Button>
                    )}
                    {toolbar !== undefined && <div className="ms-auto flex gap-2">{toolbar}</div>}
                </div>
            )}

            {selectable && selected.size > 0 && (
                <div
                    role="toolbar"
                    aria-label={t('table.selected', { count: selected.size })}
                    className="flex flex-wrap items-center gap-2 rounded-xl border bg-highlight px-3 py-2"
                >
                    <span className="me-2 text-sm font-semibold text-highlight-foreground">
                        {t('table.selected', {
                            count: displayDigits(selected.size, i18n.language),
                        })}
                    </span>
                    {bulkActions.map((action) => (
                        <Button
                            key={action.label}
                            size="sm"
                            variant={action.variant ?? 'secondary'}
                            disabled={running}
                            onClick={() => void run(action)}
                        >
                            {action.label}
                        </Button>
                    ))}
                </div>
            )}

            {query.isError && (
                <div
                    role="alert"
                    className="flex items-center justify-between gap-3 rounded-md border border-destructive/50 p-3 text-sm text-destructive"
                >
                    <span>{t('table.error')}</span>
                    <Button size="sm" variant="outline" onClick={() => void query.refetch()}>
                        {t('table.retry')}
                    </Button>
                </div>
            )}

            <Table
                aria-busy={query.isFetching}
                className={cn(query.isFetching && !query.isPending && 'opacity-60')}
            >
                <TableCaption className="sr-only">{caption}</TableCaption>
                <TableHeader>
                    {instance.getHeaderGroups().map((group) => (
                        <TableRow key={group.id} className="hover:bg-transparent">
                            {selectable && (
                                <TableHead className="w-10">
                                    <CheckboxTarget>
                                        <Checkbox
                                            aria-label={t('table.selectAll')}
                                            checked={allSelected}
                                            indeterminate={
                                                selectedOnPage.length > 0 && !allSelected
                                            }
                                            disabled={pageIds.length === 0}
                                            onChange={toggleAll}
                                        />
                                    </CheckboxTarget>
                                </TableHead>
                            )}
                            {group.headers.map((header) => {
                                const columnMeta = header.column.columnDef.meta;
                                const sortKey = columnMeta?.sortKey;
                                const direction =
                                    sortKey === undefined
                                        ? null
                                        : sortDirection(state.sort, sortKey);
                                const Icon =
                                    direction === 'asc'
                                        ? ArrowUp
                                        : direction === 'desc'
                                          ? ArrowDown
                                          : ArrowUpDown;
                                return (
                                    <TableHead
                                        key={header.id}
                                        className={columnMeta?.className}
                                        aria-sort={
                                            sortKey === undefined
                                                ? undefined
                                                : direction === 'asc'
                                                  ? 'ascending'
                                                  : direction === 'desc'
                                                    ? 'descending'
                                                    : 'none'
                                        }
                                    >
                                        {header.isPlaceholder ? null : sortKey === undefined ? (
                                            <instance.FlexRender header={header} />
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() => actions.toggleSort(sortKey)}
                                                className="inline-flex h-10 items-center gap-1 rounded-sm hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                            >
                                                <instance.FlexRender header={header} />
                                                <Icon className="size-3.5" aria-hidden="true" />
                                            </button>
                                        )}
                                    </TableHead>
                                );
                            })}
                        </TableRow>
                    ))}
                </TableHeader>
                <TableBody>
                    {query.isPending ? (
                        <>
                            {Array.from({ length: 5 }, (_, index) => (
                                <TableRow key={index} aria-hidden="true">
                                    <TableCell colSpan={columnCount}>
                                        <div className="h-4 animate-pulse rounded bg-muted" />
                                    </TableCell>
                                </TableRow>
                            ))}
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={columnCount} className="sr-only">
                                    <span role="status">{t('table.loading')}</span>
                                </TableCell>
                            </TableRow>
                        </>
                    ) : rows.length === 0 ? (
                        <TableRow className="hover:bg-transparent">
                            <TableCell
                                colSpan={columnCount}
                                className="py-10 text-center text-muted-foreground"
                            >
                                {hasFilters
                                    ? t('table.emptyFiltered')
                                    : (emptyMessage ?? t('table.empty'))}
                            </TableCell>
                        </TableRow>
                    ) : (
                        instance.getRowModel().rows.map((row) => (
                            <TableRow key={row.id} data-selected={selected.has(row.id)}>
                                {selectable && (
                                    <TableCell>
                                        <CheckboxTarget>
                                            <Checkbox
                                                aria-label={t('table.selectRow')}
                                                aria-describedby={`${tableId}-${row.id}`}
                                                checked={selected.has(row.id)}
                                                onChange={() => toggleRow(row.id)}
                                            />
                                        </CheckboxTarget>
                                    </TableCell>
                                )}
                                {row.getAllCells().map((cell, index) => (
                                    <TableCell
                                        key={cell.id}
                                        // The first column names the row for its checkbox.
                                        id={index === 0 ? `${tableId}-${row.id}` : undefined}
                                        className={cell.column.columnDef.meta?.className}
                                    >
                                        <instance.FlexRender cell={cell} />
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))
                    )}
                </TableBody>
            </Table>

            {meta !== undefined && (
                <Pagination
                    page={meta.current_page}
                    lastPage={lastPage}
                    total={meta.total}
                    size={state.size}
                    onPage={actions.setPage}
                    onSize={actions.setSize}
                />
            )}
        </div>
    );
}

/** Makes the whole corner of the row the click target of its small checkbox (44 px, docs/05). */
function CheckboxTarget({ children }: { children: ReactNode }) {
    return (
        <label className="-m-3.5 flex size-11 cursor-pointer items-center justify-center">
            {children}
        </label>
    );
}

function FilterControl({
    filter,
    value,
    onChange,
}: {
    filter: FilterConfig;
    value: string;
    onChange: (value: string) => void;
}) {
    const { t } = useTranslation();

    if (filter.type === 'select') {
        return (
            <div className="w-44">
                <Select
                    value={value === '' ? ALL : value}
                    onValueChange={(next) => onChange(next === ALL ? '' : next)}
                >
                    <SelectTrigger aria-label={filter.label}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>
                            {filter.label}: {t('table.filterAll')}
                        </SelectItem>
                        {filter.options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        );
    }

    return <TextFilter label={filter.label} value={value} onChange={onChange} />;
}

const DEBOUNCE_MS = 300;

/** A search box that waits for a pause in typing before it changes the URL (and fetches). */
export function TextFilter({
    label,
    value,
    onChange,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
}) {
    const [draft, setDraft] = useState(value);
    // The last value this box sent to (or read from) the URL.
    const [known, setKnown] = useState(value);

    // The URL changed from outside (back button, cleared filters): show it. A value this box sent
    // itself is already known, so typing that continues meanwhile is never overwritten.
    if (value !== known) {
        setKnown(value);
        setDraft(value);
    }

    useEffect(() => {
        if (draft === value) {
            return;
        }
        const timer = setTimeout(() => {
            setKnown(draft);
            onChange(draft);
        }, DEBOUNCE_MS);
        return () => clearTimeout(timer);
    }, [draft, value, onChange]);

    return (
        <Input
            type="search"
            aria-label={label}
            placeholder={label}
            className="w-56"
            value={draft}
            onChange={(event) => setDraft(event.target.value)}
        />
    );
}

export function Pagination({
    page,
    lastPage,
    total,
    size,
    onPage,
    onSize,
}: {
    page: number;
    lastPage: number;
    total: number;
    size: number;
    onPage: (page: number) => void;
    onSize: (size: number) => void;
}) {
    const { t, i18n } = useTranslation();
    const { dir } = useDirection();
    const digits = (value: number) => displayDigits(value, i18n.language);
    // "Previous" points toward where the text starts: right in RTL, left in LTR.
    const Previous = dir === 'rtl' ? ChevronRight : ChevronLeft;
    const Next = dir === 'rtl' ? ChevronLeft : ChevronRight;

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <span className="text-muted-foreground">
                {t('table.total', { total: digits(total) })}
            </span>
            <div className="flex items-center gap-2">
                <div className="w-20">
                    <Select value={String(size)} onValueChange={(next) => onSize(Number(next))}>
                        <SelectTrigger aria-label={t('table.rowsPerPage')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {PAGE_SIZES.map((option) => (
                                <SelectItem key={option} value={String(option)}>
                                    {digits(option)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <Button
                    variant="outline"
                    size="icon"
                    aria-label={t('table.previous')}
                    disabled={page <= 1}
                    onClick={() => onPage(page - 1)}
                >
                    <Previous className="size-4" aria-hidden="true" />
                </Button>
                <span aria-live="polite">
                    {t('table.page', { page: digits(page), pages: digits(lastPage) })}
                </span>
                <Button
                    variant="outline"
                    size="icon"
                    aria-label={t('table.next')}
                    disabled={page >= lastPage}
                    onClick={() => onPage(page + 1)}
                >
                    <Next className="size-4" aria-hidden="true" />
                </Button>
            </div>
        </div>
    );
}
