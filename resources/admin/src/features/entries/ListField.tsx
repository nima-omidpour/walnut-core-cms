import {
    ChevronDown,
    ChevronUp,
    ImageIcon,
    ListPlus,
    Pencil,
    Plus,
    Trash2,
    Undo2,
    X,
} from 'lucide-react';
import { memo, useCallback, useEffect, useId, useMemo, useRef, useState } from 'react';
import { useController, useFormContext } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { Input } from '../../components/ui/input';
import { JalaliDatePicker } from '../../components/ui/jalali-date-picker';
import { NumberInput } from '../../components/ui/number-input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '../../components/ui/table';
import { displayDigits, formatNumber } from '../../lib/digits';
import type { ContentFieldData } from '../../types/generated';
import type { MediaSource } from '../blocks/context';
import { dayToInstant, instantToDay } from './day';
import type { EntryFormValues } from './form';
import {
    countMany,
    makeMany,
    newRow,
    rowName,
    toRows,
    type ListRow,
    type ManyRows,
} from './list-rows';
import { useRowOptions, type RowOptions } from './use-row-options';

const controlClass =
    'h-10 w-full rounded-md border border-input bg-card px-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50';

/**
 * A list field of the content type (ADR 0022): how many rows it has, and a dialog where they are
 * edited as a table. A list that numbers its rows can add many at once. Everything goes into the
 * editor form, so it is saved and autosaved with the entry; the server checks each row.
 */
export function ListField({
    field,
    fields,
    media,
    readOnly,
}: {
    field: ContentFieldData;
    /** Every field of the content type, for the lists that references choose from. */
    fields: readonly ContentFieldData[];
    media: MediaSource | null;
    readOnly: boolean;
}) {
    const { t, i18n } = useTranslation();
    const { control } = useFormContext<EntryFormValues>();
    const { field: input, fieldState } = useController({ control, name: `fields.${field.name}` });
    const [open, setOpen] = useState(false);
    const helpId = useId();
    const rows = useMemo(() => toRows(input.value), [input.value]);
    const message = fieldState.error?.message;

    return (
        <div className="space-y-2">
            <p className="text-sm text-muted-foreground">
                {rows.length === 0
                    ? t('editor.rows.none')
                    : t('editor.rows.count', { number: formatNumber(rows.length, i18n.language) })}
            </p>
            <Button
                variant="outline"
                className="w-full"
                aria-describedby={field.help === null ? undefined : helpId}
                data-invalid={message === undefined ? undefined : true}
                onClick={() => setOpen(true)}
            >
                {rows.length === 0 ? (
                    <Plus className="size-4" aria-hidden="true" />
                ) : (
                    <Pencil className="size-4" aria-hidden="true" />
                )}
                {t(rows.length === 0 ? 'editor.rows.start' : 'editor.rows.edit', {
                    list: field.label,
                })}
            </Button>
            {field.help !== null && (
                <p id={helpId} className="text-xs text-muted-foreground">
                    {field.help}
                </p>
            )}
            {message !== undefined && (
                <p role="alert" className="text-sm text-destructive">
                    {displayDigits(message, i18n.language)}
                </p>
            )}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="flex max-h-[95dvh] max-w-6xl flex-col overflow-hidden">
                    <ListEditor
                        field={field}
                        fields={fields}
                        rows={rows}
                        media={media}
                        readOnly={readOnly}
                        onChange={(next) => input.onChange(next.length === 0 ? null : next)}
                    />
                </DialogContent>
            </Dialog>
        </div>
    );
}

function ListEditor({
    field,
    fields,
    rows,
    media,
    readOnly,
    onChange,
}: {
    field: ContentFieldData;
    fields: readonly ContentFieldData[];
    rows: ListRow[];
    media: MediaSource | null;
    readOnly: boolean;
    onChange: (rows: ListRow[]) => void;
}) {
    const { t, i18n } = useTranslation();
    const columns = field.fields ?? [];
    const options = useRowOptions(columns, fields);
    const [adding, setAdding] = useState(false);
    const full = field.max !== null && rows.length >= field.max;

    // A new row may be far below: go to it and start in its first cell.
    const table = useRef<HTMLDivElement>(null);
    const goTo = useRef<number | null>(null);
    useEffect(() => {
        if (goTo.current !== null) {
            const row = table.current?.querySelectorAll('tbody tr')[goTo.current];
            goTo.current = null;
            row?.querySelector<HTMLElement>('input, select, textarea, button')?.focus();
        }
    }, [rows.length]);
    const add = (added: ListRow[]) => {
        goTo.current = rows.length;
        onChange([...rows, ...added]);
    };

    // Removed rows can be brought back until the dialog closes, the last one first.
    const [removed, setRemoved] = useState<{ row: ListRow; index: number }[]>([]);
    const last = removed.at(-1);
    const undoButton = useRef<HTMLButtonElement>(null);
    useEffect(() => {
        // The button that was pressed went away with its row; keyboard users go on from here, and
        // can press it again while there is more to bring back.
        undoButton.current?.focus({ preventScroll: true });
    }, [last]);
    const undo = () => {
        if (last === undefined) {
            return;
        }
        const next = [...rows];
        const index = Math.min(last.index, next.length);
        next.splice(index, 0, last.row);
        goTo.current = index;
        onChange(next);
        setRemoved(removed.slice(0, -1));
    };

    // The handlers stay the same between renders, so typing in one row draws only that row again.
    const latest = useRef({ rows, onChange });
    useEffect(() => {
        latest.current = { rows, onChange };
    });
    const change = useCallback((id: string, name: string, value: unknown) => {
        latest.current.onChange(
            latest.current.rows.map((row) => (row.id === id ? { ...row, [name]: value } : row)),
        );
    }, []);
    const remove = useCallback((id: string) => {
        const index = latest.current.rows.findIndex((row) => row.id === id);
        const row = latest.current.rows[index];
        if (row !== undefined) {
            setRemoved((current) => [...current, { row, index }]);
            latest.current.onChange(latest.current.rows.filter((item) => item.id !== id));
        }
    }, []);
    const move = useCallback((id: string, offset: number) => {
        const next = [...latest.current.rows];
        const from = next.findIndex((row) => row.id === id);
        const [moved] = next.splice(from, 1);
        if (moved !== undefined) {
            next.splice(from + offset, 0, moved);
            latest.current.onChange(next);
        }
    }, []);

    return (
        <>
            <DialogHeader>
                <DialogTitle>{field.label}</DialogTitle>
                <DialogDescription>{field.help ?? t('editor.rows.hint')}</DialogDescription>
            </DialogHeader>

            {adding && (
                <AddMany
                    field={field}
                    rows={rows}
                    options={options}
                    media={media}
                    onAdd={(added) => {
                        add(added);
                        setAdding(false);
                    }}
                    onCancel={() => setAdding(false)}
                />
            )}

            <div ref={table} className="flex min-h-0 flex-1 flex-col [&>div]:overflow-y-auto">
                {rows.length === 0 ? (
                    <p className="rounded-xl border bg-card p-6 text-center text-sm text-muted-foreground">
                        {t('editor.rows.none')}
                    </p>
                ) : (
                    <Table>
                        <TableHeader className="sticky top-0 z-10 bg-card">
                            <tr className="border-b">
                                {columns.map((column) => (
                                    <TableHead key={column.name} className="whitespace-nowrap">
                                        {column.label}
                                        {column.required && (
                                            <span
                                                aria-hidden="true"
                                                className="ms-1 text-destructive"
                                            >
                                                *
                                            </span>
                                        )}
                                    </TableHead>
                                ))}
                                {!readOnly && (
                                    <TableHead>
                                        <span className="sr-only">{t('editor.rows.actions')}</span>
                                    </TableHead>
                                )}
                            </tr>
                        </TableHeader>
                        <TableBody>
                            {rows.map((row, index) => (
                                <EditorRow
                                    key={row.id}
                                    row={row}
                                    name={rowName(columns, row, index, i18n.language)}
                                    columns={columns}
                                    options={options}
                                    media={media}
                                    readOnly={readOnly}
                                    first={index === 0}
                                    last={index === rows.length - 1}
                                    onChange={change}
                                    onRemove={remove}
                                    onMove={move}
                                />
                            ))}
                        </TableBody>
                    </Table>
                )}
            </div>

            <DialogFooter className="flex-wrap justify-between">
                <div className="flex flex-wrap items-center gap-2">
                    {!readOnly && (
                        <Button
                            variant="outline"
                            disabled={full}
                            onClick={() => add([newRow(columns)])}
                        >
                            <Plus className="size-4" aria-hidden="true" />
                            {t('editor.rows.add')}
                        </Button>
                    )}
                    {!readOnly && field.numbering !== null && (
                        <Button
                            variant="outline"
                            disabled={full || adding}
                            onClick={() => setAdding(true)}
                        >
                            <ListPlus className="size-4" aria-hidden="true" />
                            {t('editor.rows.addMany')}
                        </Button>
                    )}
                    <p role="status" className="text-sm text-muted-foreground">
                        {last !== undefined &&
                            t('editor.rows.removed', {
                                row: rowName(columns, last.row, last.index, i18n.language),
                            })}
                    </p>
                    {last !== undefined && (
                        <Button ref={undoButton} variant="ghost" disabled={full} onClick={undo}>
                            <Undo2 className="size-4 ltr:-scale-x-100" aria-hidden="true" />
                            {t('editor.rows.undo')}
                        </Button>
                    )}
                </div>
                <DialogClose asChild>
                    <Button>{t('editor.rows.done')}</Button>
                </DialogClose>
            </DialogFooter>
        </>
    );
}

const EditorRow = memo(function EditorRow({
    row,
    name,
    columns,
    options,
    media,
    readOnly,
    first,
    last,
    onChange,
    onRemove,
    onMove,
}: {
    row: ListRow;
    name: string;
    columns: readonly ContentFieldData[];
    options: RowOptions;
    media: MediaSource | null;
    readOnly: boolean;
    first: boolean;
    last: boolean;
    onChange: (id: string, name: string, value: unknown) => void;
    onRemove: (id: string) => void;
    onMove: (id: string, offset: number) => void;
}) {
    const { t } = useTranslation();

    return (
        <TableRow>
            {columns.map((column) => (
                <TableCell key={column.name} className="min-w-28 p-2">
                    <CellControl
                        field={column}
                        value={row[column.name]}
                        label={t('editor.rows.cell', { field: column.label, row: name })}
                        options={options}
                        media={media}
                        readOnly={readOnly}
                        onChange={(value) => onChange(row.id, column.name, value)}
                    />
                </TableCell>
            ))}
            {!readOnly && (
                <TableCell className="p-2">
                    <div className="flex justify-end">
                        <Button
                            variant="ghost"
                            size="icon"
                            disabled={first}
                            aria-label={t('editor.rows.moveUp', { row: name })}
                            onClick={() => onMove(row.id, -1)}
                        >
                            <ChevronUp className="size-4" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            disabled={last}
                            aria-label={t('editor.rows.moveDown', { row: name })}
                            onClick={() => onMove(row.id, 1)}
                        >
                            <ChevronDown className="size-4" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('editor.rows.remove', { row: name })}
                            onClick={() => onRemove(row.id)}
                        >
                            <Trash2 className="size-4" aria-hidden="true" />
                        </Button>
                    </div>
                </TableCell>
            )}
        </TableRow>
    );
});

/** The control for one value of a row; native selects, because a table may have hundreds. */
function CellControl({
    id,
    field,
    value,
    label,
    options,
    media,
    readOnly,
    onChange,
}: {
    id?: string;
    field: ContentFieldData;
    value: unknown;
    /** What it is called for screen readers; without one a <label> points at `id`. */
    label?: string;
    options: RowOptions;
    media: MediaSource | null;
    readOnly: boolean;
    onChange: (value: unknown) => void;
}) {
    const { t } = useTranslation();
    const text = typeof value === 'string' || typeof value === 'number' ? String(value) : '';

    switch (field.type) {
        case 'number':
            return (
                <NumberInput
                    id={id}
                    aria-label={label}
                    className="h-10"
                    allowDecimal={field.decimals}
                    disabled={readOnly}
                    value={text}
                    onValueChange={onChange}
                />
            );
        case 'boolean':
            return (
                <Checkbox
                    id={id}
                    aria-label={label}
                    disabled={readOnly}
                    checked={value === true}
                    onChange={(event) => onChange(event.target.checked)}
                />
            );
        case 'select':
        case 'reference': {
            const choices =
                field.type === 'select' ? (field.options ?? []) : (options[field.of ?? ''] ?? []);
            const known = choices.some((choice) => choice.value === value);
            return (
                <select
                    id={id}
                    aria-label={label}
                    className={controlClass}
                    disabled={readOnly}
                    value={known ? text : ''}
                    onChange={(event) =>
                        onChange(event.target.value === '' ? null : event.target.value)
                    }
                >
                    {(!field.required || !known) && (
                        <option value="">{t('editor.sidebar.noValue')}</option>
                    )}
                    {choices.map((choice) => (
                        <option key={choice.value} value={choice.value}>
                            {choice.label}
                        </option>
                    ))}
                </select>
            );
        }
        case 'date':
            return (
                <JalaliDatePicker
                    id={id}
                    aria-label={label ?? field.label}
                    value={dayToInstant(value)}
                    onChange={(next) => onChange(instantToDay(next))}
                />
            );
        case 'media':
            return (
                <CellMedia
                    label={label ?? field.label}
                    value={value}
                    media={media}
                    readOnly={readOnly}
                    onChange={onChange}
                />
            );
        case 'textarea':
            return (
                <textarea
                    id={id}
                    aria-label={label}
                    rows={2}
                    dir="auto"
                    className={`${controlClass} h-auto min-w-48 py-2`}
                    maxLength={field.max ?? undefined}
                    disabled={readOnly}
                    value={text}
                    onChange={(event) => onChange(event.target.value)}
                />
            );
        default:
            // text and url
            return (
                <Input
                    id={id}
                    aria-label={label}
                    className="h-10"
                    dir={field.type === 'url' ? 'ltr' : 'auto'}
                    maxLength={field.max ?? undefined}
                    disabled={readOnly}
                    value={text}
                    onChange={(event) => onChange(event.target.value)}
                />
            );
    }
}

/** A picture in a table cell: a small preview that opens the media library. */
function CellMedia({
    label,
    value,
    media,
    readOnly,
    onChange,
}: {
    label: string;
    value: unknown;
    media: MediaSource | null;
    readOnly: boolean;
    onChange: (value: number | null) => void;
}) {
    const { t, i18n } = useTranslation();
    const id = typeof value === 'number' && value > 0 ? value : null;
    const thumbnail = id === null ? null : (media?.thumbnail?.(id) ?? null);

    const choose = async () => {
        const [item] = (await media?.pick({ multiple: false })) ?? [];
        if (item !== undefined) {
            onChange(item.id);
        }
    };

    return (
        <div className="flex items-center gap-1">
            <button
                type="button"
                aria-label={t('editor.rows.chooseMedia', { field: label })}
                disabled={readOnly || media === null}
                className="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted text-xs text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50"
                onClick={() => void choose()}
            >
                {thumbnail !== null ? (
                    <img src={thumbnail} alt="" className="size-full object-cover" />
                ) : id !== null ? (
                    displayDigits(`#${id}`, i18n.language)
                ) : (
                    <ImageIcon className="size-4" aria-hidden="true" />
                )}
            </button>
            {id !== null && !readOnly && (
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={t('editor.rows.removeMedia', { field: label })}
                    onClick={() => onChange(null)}
                >
                    <X className="size-4" aria-hidden="true" />
                </Button>
            )}
        </div>
    );
}

/** More rows than this for one group (a floor, a row of seats) is a slip of the finger. */
const PER_GROUP_MAX = 99;

/** "From floor 2 to 8, 4 on each": numbers the new rows and gives them all the same values. */
function AddMany({
    field,
    rows,
    options,
    media,
    onAdd,
    onCancel,
}: {
    field: ContentFieldData;
    rows: ListRow[];
    options: RowOptions;
    media: MediaSource | null;
    onAdd: (rows: ListRow[]) => void;
    onCancel: () => void;
}) {
    const { t, i18n } = useTranslation();
    const lang = i18n.language;
    const id = useId();
    const columns = field.fields ?? [];
    const group = columns.find((column) => column.name === field.numbering?.group);
    const shared = columns.filter(
        (column) =>
            column.name !== field.numbering?.group && column.name !== field.numbering?.number,
    );
    const [range, setRange] = useState({ from: '1', to: '', perGroup: '' });
    const [scheme, setScheme] = useState<ManyRows['scheme']>('group');
    const [values, setValues] = useState<Record<string, unknown>>(() => {
        const row: Record<string, unknown> = newRow(shared);
        delete row.id;
        return row;
    });

    const label = group?.label ?? '';
    const room = field.max === null ? Infinity : field.max - rows.length;
    const many: ManyRows = {
        from: Number(range.from),
        to: Number(range.to),
        perGroup: Number(range.perGroup),
        scheme,
        values,
    };
    const filled = range.from !== '' && range.to !== '' && many.perGroup > 0;
    const problem = !filled
        ? null
        : many.to < many.from
          ? t('editor.rows.many.order', { group: label })
          : many.perGroup > PER_GROUP_MAX ||
              (group?.max !== null && group?.max !== undefined && many.to > group.max) ||
              (group?.min !== null && group?.min !== undefined && many.from < group.min) ||
              countMany(many) > room
            ? t('editor.rows.many.tooMany', { max: formatNumber(field.max ?? 0, lang) })
            : null;
    const added = filled && problem === null ? makeMany(field, rows, many, lang) : [];
    const skipped = filled && problem === null ? countMany(many) - added.length : 0;

    const numbers = [
        { key: 'from', label: t('editor.rows.many.from', { group: label }) },
        { key: 'to', label: t('editor.rows.many.to', { group: label }) },
        { key: 'perGroup', label: t('editor.rows.many.perGroup', { group: label }) },
    ] as const;

    return (
        <section
            aria-labelledby={`${id}-title`}
            className="max-h-[45dvh] space-y-4 overflow-y-auto rounded-lg border bg-card p-4"
        >
            <h3 id={`${id}-title`} className="text-sm font-semibold">
                {t('editor.rows.addMany')}
            </h3>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {numbers.map((number) => (
                    <div key={number.key} className="space-y-1.5">
                        <label
                            htmlFor={`${id}-${number.key}`}
                            className="block text-sm font-medium"
                        >
                            {number.label}
                        </label>
                        <NumberInput
                            id={`${id}-${number.key}`}
                            className="h-10"
                            maxLength={4}
                            value={range[number.key]}
                            onValueChange={(value) => setRange({ ...range, [number.key]: value })}
                        />
                    </div>
                ))}
                <div className="space-y-1.5">
                    <label htmlFor={`${id}-scheme`} className="block text-sm font-medium">
                        {t('editor.rows.many.scheme')}
                    </label>
                    <select
                        id={`${id}-scheme`}
                        className={controlClass}
                        value={scheme}
                        onChange={(event) =>
                            setScheme(event.target.value === 'running' ? 'running' : 'group')
                        }
                    >
                        <option value="group">
                            {t('editor.rows.many.byGroup', {
                                group: label,
                                example: displayDigits('201, 202', lang).replace(
                                    ',',
                                    lang === 'fa' ? '،' : ',',
                                ),
                            })}
                        </option>
                        <option value="running">
                            {t('editor.rows.many.running', {
                                example: displayDigits('1, 2', lang).replace(
                                    ',',
                                    lang === 'fa' ? '،' : ',',
                                ),
                            })}
                        </option>
                    </select>
                </div>
                {shared.map((column) => (
                    <div key={column.name} className="space-y-1.5">
                        <label
                            htmlFor={`${id}-value-${column.name}`}
                            className="block text-sm font-medium"
                        >
                            {column.label}
                        </label>
                        <CellControl
                            id={`${id}-value-${column.name}`}
                            field={column}
                            value={values[column.name]}
                            options={options}
                            media={media}
                            readOnly={false}
                            onChange={(value) => setValues({ ...values, [column.name]: value })}
                        />
                    </div>
                ))}
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <Button disabled={added.length === 0} onClick={() => onAdd(added)}>
                    {added.length === 0
                        ? t('editor.rows.add')
                        : t('editor.rows.many.submit', {
                              number: formatNumber(added.length, lang),
                          })}
                </Button>
                <Button variant="ghost" onClick={onCancel}>
                    {t('editor.cancel')}
                </Button>
                <p role="status" className="text-sm text-muted-foreground">
                    {problem ??
                        (skipped > 0
                            ? t('editor.rows.many.skipped', { number: formatNumber(skipped, lang) })
                            : '')}
                </p>
            </div>
        </section>
    );
}
