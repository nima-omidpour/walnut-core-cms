import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { onTabListKeyDown } from '../../lib/tab-keys';
import { cn } from '../../lib/utils';
import type { TaxonomyData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { deleteTaxonomy, deleteTerm, reorderTerms, TAXONOMIES_KEY, taxonomiesQuery } from './api';
import { TaxonomyFormDialog } from './TaxonomyForm';
import { TermFormDialog } from './TermForm';
import { TermTree } from './TermTree';
import { flattenTerms, moveTerm, sameOrder, toOrder, type FlatTerm, type TermMove } from './tree';

type Confirm = { kind: 'term'; term: FlatTerm } | { kind: 'taxonomy'; taxonomy: TaxonomyData };

/** Categories, tags and custom taxonomies with their (nested) terms (task 1.10, docs/05). */
export default function TermsPage() {
    const { t } = useTranslation();
    const user = useCurrentUser();
    const canView = can(user, 'content.view');
    const canManage = can(user, 'content.terms');
    const queryClient = useQueryClient();

    const taxonomies = useQuery({ ...taxonomiesQuery, enabled: canView });
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [termDialog, setTermDialog] = useState<{ termId?: number } | null>(null);
    const [taxonomyDialog, setTaxonomyDialog] = useState<'new' | 'rename' | null>(null);
    const [confirm, setConfirm] = useState<Confirm | null>(null);

    const list = taxonomies.data ?? [];
    const taxonomy = list.find((item) => item.id === selectedId) ?? list[0];
    const nodes = useMemo(
        () => (taxonomy === undefined ? [] : flattenTerms(taxonomy.terms, taxonomy.hierarchical)),
        [taxonomy],
    );

    const fail = (error: unknown) => toast.error(serverMessage(error) ?? t('form.unexpected'));

    const reorder = useMutation({
        mutationFn: ({ id, next }: { id: number; next: FlatTerm[] }) =>
            reorderTerms(id, toOrder(next)),
        onMutate: ({ id, next }) => {
            // Show the new order at once; a failure reloads the saved one.
            const order = new Map(toOrder(next).map((item) => [item.id, item]));
            queryClient.setQueryData<TaxonomyData[]>(TAXONOMIES_KEY, (current) =>
                current?.map((item) =>
                    item.id !== id
                        ? item
                        : {
                              ...item,
                              terms: item.terms.map((term) => {
                                  const placed = order.get(term.id);
                                  return placed === undefined
                                      ? term
                                      : {
                                            ...term,
                                            parent_id: placed.parent_id,
                                            position: placed.position,
                                        };
                              }),
                          },
                ),
            );
        },
        onSuccess: () => toast.success(t('terms.orderSaved')),
        onError: fail,
        onSettled: () => queryClient.invalidateQueries({ queryKey: TAXONOMIES_KEY }),
    });

    const remove = useMutation({
        mutationFn: async (target: Confirm) => {
            if (target.kind === 'term') {
                await deleteTerm(target.term.id);
            } else {
                await deleteTaxonomy(target.taxonomy.id);
            }
        },
        onSuccess: async (_, target) => {
            if (target.kind === 'taxonomy') {
                setSelectedId(null);
            }
            setConfirm(null);
            toast.success(t('terms.deleted'));
            await queryClient.invalidateQueries({ queryKey: TAXONOMIES_KEY });
        },
        onError: fail,
    });

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    const save = (next: FlatTerm[] | null) => {
        if (taxonomy !== undefined && next !== null && !sameOrder(next, nodes)) {
            reorder.mutate({ id: taxonomy.id, next });
        }
    };
    const onMove = (id: number, move: TermMove) =>
        taxonomy !== undefined && save(moveTerm(nodes, id, move, taxonomy.hierarchical));

    return (
        <>
            <PageHeader
                title={t('terms.title')}
                description={t('terms.pageDescription')}
                actions={
                    canManage ? (
                        <Button variant="outline" onClick={() => setTaxonomyDialog('new')}>
                            <Plus className="size-[18px]" aria-hidden="true" />
                            {t('terms.taxonomy.create')}
                        </Button>
                    ) : undefined
                }
            />

            {taxonomies.isPending ? (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('table.loading')}
                </p>
            ) : taxonomies.isError ? (
                <p role="alert" className="text-sm text-destructive">
                    {t('form.unexpected')}
                </p>
            ) : (
                <div className="space-y-4">
                    <div
                        role="tablist"
                        aria-label={t('terms.taxonomies')}
                        onKeyDown={onTabListKeyDown}
                        className="flex flex-wrap gap-1 border-b"
                    >
                        {list.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                role="tab"
                                id={`taxonomy-tab-${item.id}`}
                                aria-selected={item.id === taxonomy?.id}
                                tabIndex={item.id === taxonomy?.id ? 0 : -1}
                                aria-controls="taxonomy-panel"
                                onClick={() => setSelectedId(item.id)}
                                className={cn(
                                    '-mb-px min-h-11 border-b-2 px-4 text-sm font-medium',
                                    item.id === taxonomy?.id
                                        ? 'border-primary text-foreground'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {item.name}
                            </button>
                        ))}
                    </div>

                    {taxonomy !== undefined && (
                        <section
                            id="taxonomy-panel"
                            role="tabpanel"
                            aria-labelledby={`taxonomy-tab-${taxonomy.id}`}
                            className="space-y-3"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="w-full text-sm text-muted-foreground sm:w-auto sm:flex-1">
                                    {taxonomy.hierarchical
                                        ? t('terms.hintNested')
                                        : t('terms.hintFlat')}
                                </p>
                                {canManage && (
                                    <>
                                        <Button
                                            variant="ghost"
                                            onClick={() => setTaxonomyDialog('rename')}
                                        >
                                            <Pencil className="size-4" aria-hidden="true" />
                                            {t('terms.taxonomy.rename')}
                                        </Button>
                                        {!taxonomy.built_in && (
                                            <Button
                                                variant="ghost"
                                                className="text-destructive"
                                                onClick={() =>
                                                    setConfirm({ kind: 'taxonomy', taxonomy })
                                                }
                                            >
                                                <Trash2 className="size-4" aria-hidden="true" />
                                                {t('terms.taxonomy.delete')}
                                            </Button>
                                        )}
                                        <Button onClick={() => setTermDialog({})}>
                                            <Plus className="size-[18px]" aria-hidden="true" />
                                            {t('terms.create')}
                                        </Button>
                                    </>
                                )}
                            </div>

                            {nodes.length === 0 ? (
                                <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                                    {t('terms.empty')}
                                </p>
                            ) : (
                                <TermTree
                                    nodes={nodes}
                                    hierarchical={taxonomy.hierarchical}
                                    canManage={canManage}
                                    busy={reorder.isPending}
                                    label={taxonomy.name}
                                    onReorder={save}
                                    onMove={onMove}
                                    onEdit={(termId) => setTermDialog({ termId })}
                                    onDelete={(term) => setConfirm({ kind: 'term', term })}
                                />
                            )}
                        </section>
                    )}
                </div>
            )}

            {taxonomy !== undefined && (
                <TermFormDialog
                    open={termDialog !== null}
                    onOpenChange={(open) => !open && setTermDialog(null)}
                    taxonomy={taxonomy}
                    nodes={nodes}
                    termId={termDialog?.termId}
                />
            )}
            <TaxonomyFormDialog
                open={taxonomyDialog !== null}
                onOpenChange={(open) => !open && setTaxonomyDialog(null)}
                taxonomy={taxonomyDialog === 'rename' ? taxonomy : undefined}
                onCreated={(created) => setSelectedId(created.id)}
            />
            <ConfirmDialog
                open={confirm !== null}
                onOpenChange={(open) => !open && setConfirm(null)}
                title={
                    confirm?.kind === 'taxonomy'
                        ? t('terms.taxonomy.deleteTitle', { name: confirm.taxonomy.name })
                        : t('terms.deleteTitle', { name: confirm?.term.name ?? '' })
                }
                description={
                    confirm?.kind === 'taxonomy'
                        ? t('terms.taxonomy.deleteDescription')
                        : t('terms.deleteDescription')
                }
                confirmLabel={t('terms.confirmDelete')}
                busy={remove.isPending}
                onConfirm={() => confirm !== null && remove.mutate(confirm)}
            />
        </>
    );
}
