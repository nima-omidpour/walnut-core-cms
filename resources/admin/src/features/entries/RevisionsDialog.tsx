import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useMemo, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toast } from '../../components/ui/toaster';
import { displayDigits } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import { cn } from '../../lib/utils';
import type {
    BlockTypeData,
    EntryData,
    RevisionData,
    RevisionDetailData,
} from '../../types/generated';
import type { BlockNode } from '../blocks/types';
import { isEditConflict, restoreRevision, revisionQuery, revisionsQuery } from './api';
import {
    describeValue,
    diffBlocks,
    type BlockDiffRow,
    type BlockDiffStatus,
    type FlatBlock,
} from './revision-diff';

export type RevisionsDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The saved entry the revisions are compared with. */
    entry: EntryData;
    definitions: ReadonlyMap<string, BlockTypeData>;
    /** The form has changes that are not saved: restoring replaces them. */
    unsaved: boolean;
    /** Called with the entry as the restore saved it. */
    onRestored: (entry: EntryData) => void;
};

/**
 * An entry's revisions (task 3.1): the saved versions on one side, and on the other a
 * side-by-side compare of the chosen one with the current version (title, excerpt, terms, search
 * engine fields and every block), with "Restore this version". A restore is a normal save, so it
 * adds a revision too and can be undone from this list.
 */
export function RevisionsDialog(props: RevisionsDialogProps) {
    const { t } = useTranslation();
    return (
        <Dialog open={props.open} onOpenChange={props.onOpenChange}>
            <DialogContent className="flex h-[88vh] max-w-6xl flex-col gap-3 p-0 sm:p-0">
                <DialogHeader className="px-6 pt-6">
                    <DialogTitle>{t('revisions.title')}</DialogTitle>
                    <DialogDescription>{t('revisions.description')}</DialogDescription>
                </DialogHeader>
                {/* Mounted only while open, so the list is read fresh each time. */}
                {props.open && <RevisionsBody {...props} />}
            </DialogContent>
        </Dialog>
    );
}

function RevisionsBody({
    onOpenChange,
    entry,
    definitions,
    unsaved,
    onRestored,
}: RevisionsDialogProps) {
    const { t, i18n } = useTranslation();
    const lang = i18n.language;
    const queryClient = useQueryClient();
    const list = useQuery(revisionsQuery(entry.id));
    const [chosen, setChosen] = useState<number | null>(null);
    const [onlyDifferences, setOnlyDifferences] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [conflict, setConflict] = useState(false);

    const revisions = list.data ?? [];
    const selectedId = chosen ?? revisions[0]?.id ?? null;
    const detail = useQuery({
        ...revisionQuery(entry.id, selectedId ?? 0),
        enabled: selectedId !== null,
    });

    const restore = useMutation({
        mutationFn: (revisionId: number) => restoreRevision(entry.id, revisionId, entry.updated_at),
        onSuccess: (restored) => {
            void queryClient.invalidateQueries({ queryKey: ['entries', entry.id, 'revisions'] });
            toast.success(t('revisions.restored'));
            onRestored(restored);
            onOpenChange(false);
        },
        onError: (error) => {
            setConfirming(false);
            if (isEditConflict(error)) {
                setConflict(true);
                return;
            }
            toast.error(serverMessage(error) ?? t('form.unexpected'));
        },
    });

    const blocks = useMemo(
        () =>
            detail.data === undefined
                ? []
                : diffBlocks(detail.data.content as BlockNode[], entry.content as BlockNode[]),
        [detail.data, entry.content],
    );
    const fields = useMemo(
        () => (detail.data === undefined ? [] : fieldRows(detail.data, entry, t)),
        [detail.data, entry, t],
    );

    const changedBlocks = blocks.filter((row) => row.status !== 'same').length;
    const changedFields = fields.filter((row) => row.revision !== row.current).length;
    const identical = detail.data !== undefined && changedBlocks === 0 && changedFields === 0;
    const shownBlocks = onlyDifferences ? blocks.filter((row) => row.status !== 'same') : blocks;
    const shownFields = onlyDifferences
        ? fields.filter((row) => row.revision !== row.current)
        : fields;

    if (list.isError) {
        return (
            <p role="alert" className="px-6 pb-6 text-sm text-destructive">
                {t('revisions.loadFailed')}
            </p>
        );
    }
    if (list.isPending) {
        return (
            <p role="status" className="px-6 pb-6 text-sm text-muted-foreground">
                {t('revisions.loading')}
            </p>
        );
    }
    if (revisions.length === 0) {
        return <p className="px-6 pb-6 text-sm text-muted-foreground">{t('revisions.empty')}</p>;
    }

    return (
        <>
            <div className="grid min-h-0 flex-1 gap-4 px-6 md:grid-cols-[15rem_1fr]">
                <nav
                    aria-label={t('revisions.list')}
                    className="min-h-0 overflow-y-auto md:border-e md:pe-3"
                >
                    <ul className="space-y-1">
                        {revisions.map((revision) => (
                            <li key={revision.id}>
                                <RevisionButton
                                    revision={revision}
                                    selected={revision.id === selectedId}
                                    lang={lang}
                                    onSelect={() => {
                                        setChosen(revision.id);
                                        setConfirming(false);
                                    }}
                                />
                            </li>
                        ))}
                    </ul>
                </nav>

                <section
                    aria-label={t('revisions.compare')}
                    aria-busy={detail.isFetching}
                    className="min-h-0 space-y-4 overflow-y-auto pb-2"
                >
                    {detail.isError && (
                        <p role="alert" className="text-sm text-destructive">
                            {t('revisions.loadFailed')}
                        </p>
                    )}
                    {detail.data === undefined && !detail.isError && (
                        <p role="status" className="text-sm text-muted-foreground">
                            {t('revisions.loading')}
                        </p>
                    )}
                    {detail.data !== undefined && (
                        <>
                            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <p role="status" className="flex-1 text-sm">
                                    {identical
                                        ? t('revisions.identical')
                                        : t('revisions.summary', {
                                              blocks: displayDigits(changedBlocks, lang),
                                              fields: displayDigits(changedFields, lang),
                                          })}
                                </p>
                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={onlyDifferences}
                                        onChange={(event) =>
                                            setOnlyDifferences(event.target.checked)
                                        }
                                    />
                                    {t('revisions.onlyDifferences')}
                                </label>
                            </div>
                            {unsaved && (
                                <p className="text-xs text-muted-foreground">
                                    {t('revisions.unsavedNote')}
                                </p>
                            )}

                            <div
                                className="grid grid-cols-2 gap-3 text-xs font-semibold"
                                aria-hidden="true"
                            >
                                <span>
                                    {t('revisions.thisVersion', {
                                        date: formatDate(detail.data.created_at ?? '', lang, {
                                            withTime: true,
                                        }),
                                    })}
                                </span>
                                <span>{t('revisions.currentVersion')}</span>
                            </div>

                            <dl className="space-y-2">
                                {shownFields.map((row) => (
                                    <FieldCompare key={row.key} row={row} />
                                ))}
                            </dl>

                            <h3 className="text-sm font-semibold">{t('revisions.blocks')}</h3>
                            {shownBlocks.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {blocks.length === 0
                                        ? t('revisions.noBlocks')
                                        : t('revisions.blocksSame')}
                                </p>
                            ) : (
                                <ol className="space-y-2">
                                    {shownBlocks.map((row, index) => (
                                        <BlockCompare
                                            key={`${row.revision?.id ?? ''}|${row.current?.id ?? ''}|${index}`}
                                            row={row}
                                            definitions={definitions}
                                        />
                                    ))}
                                </ol>
                            )}
                        </>
                    )}
                </section>
            </div>

            {conflict && (
                <p
                    role="alert"
                    className="mx-6 rounded-md bg-warning px-3 py-2 text-sm text-warning-foreground"
                >
                    {t('editor.conflict.message')}
                </p>
            )}
            <DialogFooter className="border-t px-6 py-4">
                {confirming ? (
                    <>
                        <p className="me-auto self-center text-sm">
                            {unsaved ? t('revisions.confirmUnsaved') : t('revisions.confirm')}
                        </p>
                        <Button variant="outline" onClick={() => setConfirming(false)}>
                            {t('editor.cancel')}
                        </Button>
                        <Button
                            disabled={restore.isPending || selectedId === null}
                            onClick={() => selectedId !== null && restore.mutate(selectedId)}
                        >
                            {t('revisions.restore')}
                        </Button>
                    </>
                ) : (
                    <>
                        <Button variant="outline" onClick={() => onOpenChange(false)}>
                            {t('common.close')}
                        </Button>
                        <Button
                            disabled={detail.data === undefined || conflict}
                            onClick={() => setConfirming(true)}
                        >
                            {t('revisions.restoreThis')}
                        </Button>
                    </>
                )}
            </DialogFooter>
        </>
    );
}

function RevisionButton({
    revision,
    selected,
    lang,
    onSelect,
}: {
    revision: RevisionData;
    selected: boolean;
    lang: string;
    onSelect: () => void;
}) {
    const { t } = useTranslation();
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={selected ? 'true' : undefined}
            className={cn(
                'w-full rounded-md border px-3 py-2 text-start text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                selected
                    ? 'border-ring bg-accent text-accent-foreground'
                    : 'border-transparent hover:bg-muted',
            )}
        >
            <span className="block font-medium">
                {revision.created_at === null
                    ? '—'
                    : formatDate(revision.created_at, lang, { withTime: true })}
            </span>
            <span className="block truncate text-xs text-muted-foreground">
                {revision.author?.name ?? t('revisions.unknownAuthor')}
            </span>
            <span className="block truncate text-xs text-muted-foreground">{revision.title}</span>
        </button>
    );
}

type FieldRow = { key: string; label: string; revision: string; current: string };

/** The non-block fields side by side, as the text an editor would read. */
function fieldRows(
    revision: RevisionDetailData,
    entry: EntryData,
    t: (key: string) => string,
): FieldRow[] {
    const text = (value: string | null | undefined) =>
        value === null || value === undefined || value === '' ? '—' : value;
    const terms = (list: { name: string }[]) =>
        list.length === 0 ? '—' : list.map((term) => term.name).join('، ');
    const image = (fields: Record<string, unknown> | null) => {
        const value = fields?.featured_image;
        return typeof value === 'number' ? `#${value}` : '—';
    };
    const row = (key: string, a: string, b: string): FieldRow => ({
        key,
        label: t(`revisions.fields.${key}`),
        revision: a,
        current: b,
    });

    return [
        row('title', text(revision.title), text(entry.title)),
        row('excerpt', text(revision.excerpt), text(entry.excerpt)),
        row('terms', terms(revision.terms), terms(entry.terms)),
        row('featured_image', image(revision.fields), image(entry.fields)),
        row('template', text(revision.template), text(entry.template)),
        row('seo_title', text(revision.seo.title), text(entry.seo.title)),
        row('seo_description', text(revision.seo.description), text(entry.seo.description)),
        row('seo_canonical', text(revision.seo.canonical), text(entry.seo.canonical)),
        row('seo_robots', text(revision.seo.robots), text(entry.seo.robots)),
    ];
}

function FieldCompare({ row }: { row: FieldRow }) {
    const { t } = useTranslation();
    const changed = row.revision !== row.current;
    return (
        <div>
            <dt className="mb-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                {row.label}
                {changed && <ChangeLabel>{t('revisions.status.changed')}</ChangeLabel>}
            </dt>
            <dd className="grid grid-cols-2 gap-3">
                <Cell tone={changed ? 'changed' : 'same'}>{row.revision}</Cell>
                <Cell tone={changed ? 'changed' : 'same'}>{row.current}</Cell>
            </dd>
        </div>
    );
}

const TONES: Record<BlockDiffStatus | 'empty', string> = {
    same: 'border bg-card',
    changed: 'border border-transparent bg-warning text-warning-foreground',
    onlyRevision: 'border border-transparent bg-info text-info-foreground',
    onlyCurrent: 'border border-transparent bg-muted text-secondary-foreground',
    empty: 'border border-dashed bg-transparent text-muted-foreground',
};

function Cell({ tone, children }: { tone: BlockDiffStatus | 'empty'; children: ReactNode }) {
    return (
        <div
            className={cn(
                'min-w-0 rounded-md px-3 py-2 text-sm break-words whitespace-pre-wrap',
                TONES[tone],
            )}
        >
            {children}
        </div>
    );
}

function ChangeLabel({ children }: { children: ReactNode }) {
    return <span className="rounded-sm bg-muted px-1.5 py-0.5 text-[11px]">{children}</span>;
}

function BlockCompare({
    row,
    definitions,
}: {
    row: BlockDiffRow;
    definitions: ReadonlyMap<string, BlockTypeData>;
}) {
    const { t } = useTranslation();
    return (
        <li>
            {row.status !== 'same' && (
                <p className="mb-1 text-xs text-muted-foreground">
                    {t(`revisions.status.${row.status}`)}
                </p>
            )}
            <div className="grid grid-cols-2 gap-3">
                <BlockCell
                    block={row.revision}
                    row={row}
                    definitions={definitions}
                    tone={row.revision === null ? 'empty' : row.status}
                />
                <BlockCell
                    block={row.current}
                    row={row}
                    definitions={definitions}
                    tone={row.current === null ? 'empty' : row.status}
                />
            </div>
        </li>
    );
}

function BlockCell({
    block,
    row,
    definitions,
    tone,
}: {
    block: FlatBlock | null;
    row: BlockDiffRow;
    definitions: ReadonlyMap<string, BlockTypeData>;
    tone: BlockDiffStatus | 'empty';
}) {
    if (block === null) {
        return <Cell tone="empty">—</Cell>;
    }
    const definition = definitions.get(block.type);
    const entries = Object.entries(block.attrs);

    return (
        <Cell tone={tone}>
            <div style={{ paddingInlineStart: `${block.depth}rem` }}>
                <p className="mb-1 text-xs font-semibold">{definition?.label ?? block.type}</p>
                {entries.length === 0 ? null : (
                    <dl className="space-y-1">
                        {entries.map(([key, value]) => (
                            <div key={key}>
                                <dt className="text-[11px] opacity-80">
                                    {definition?.fields.find((field) => field.name === key)
                                        ?.label ?? key}
                                </dt>
                                <dd
                                    className={cn(
                                        row.status === 'changed' &&
                                            row.changedKeys.includes(key) &&
                                            'font-semibold underline decoration-dotted',
                                    )}
                                >
                                    {describeValue(value)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                )}
            </div>
        </Cell>
    );
}
