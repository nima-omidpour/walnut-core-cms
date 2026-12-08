import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import {
    Table,
    TableBody,
    TableCaption,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '../../components/ui/table';
import { toast } from '../../components/ui/toaster';
import { formatNumber } from '../../lib/digits';
import type { FormData as FormDefinition } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { deleteForm, FORMS_KEY, formsQuery } from './api';

/**
 * Forms (`/admin/forms`, needs `forms.view`; task 3.4): every form with how many messages it has.
 * With `forms.manage` forms are designed and deleted.
 */
export default function FormsPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'forms.view');
    const manages = can(user, 'forms.manage');
    const queryClient = useQueryClient();
    const query = useQuery({ ...formsQuery, enabled: allowed });
    const [deleting, setDeleting] = useState<FormDefinition | null>(null);
    const [busy, setBusy] = useState(false);

    async function confirmDelete() {
        if (deleting === null) {
            return;
        }
        setBusy(true);
        try {
            await deleteForm(deleting.id);
            await queryClient.invalidateQueries({ queryKey: FORMS_KEY });
            toast.success(t('forms.deleted'));
            setDeleting(null);
        } catch (error) {
            toast.error(serverMessage(error) ?? t('form.unexpected'));
        } finally {
            setBusy(false);
        }
    }

    if (!allowed) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    const forms = query.data ?? [];

    return (
        <>
            <PageHeader
                title={t('forms.title')}
                description={t('forms.description')}
                actions={
                    manages ? (
                        <Button asChild>
                            <Link to="/forms/$formId" params={{ formId: 'new' }}>
                                <Plus className="size-[18px]" aria-hidden="true" />
                                {t('forms.create')}
                            </Link>
                        </Button>
                    ) : undefined
                }
            />

            {query.isError && (
                <p role="alert" className="text-sm text-destructive">
                    {t('forms.loadError')}
                </p>
            )}
            {query.isSuccess && forms.length === 0 && (
                <p className="text-sm text-muted-foreground">{t('forms.empty')}</p>
            )}

            {forms.length > 0 && (
                <div className="overflow-x-auto rounded-lg border bg-card">
                    <Table>
                        <TableCaption className="sr-only">{t('forms.title')}</TableCaption>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="text-start">{t('forms.name')}</TableHead>
                                <TableHead>{t('forms.messages')}</TableHead>
                                <TableHead>{t('forms.actions')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {forms.map((form) => (
                                <TableRow key={form.id}>
                                    <TableCell className="text-start">
                                        {/* Separate boxes: Persian letters of two inline
                                            elements join, whatever margin is between them. */}
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Link
                                                to="/forms/$formId/messages"
                                                params={{ formId: String(form.id) }}
                                                className="font-medium text-primary underline-offset-4 hover:underline"
                                            >
                                                {form.name}
                                            </Link>
                                            {form.registered && (
                                                <span className="rounded-full bg-muted px-2 py-0.5 text-xs">
                                                    {form.available
                                                        ? t('forms.fromModule')
                                                        : t('forms.moduleOff')}
                                                </span>
                                            )}
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-center">
                                        {formatNumber(form.submissions_count, i18n.language)}
                                        {form.unread_count > 0 && (
                                            <span className="ms-2 rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">
                                                {t('forms.unread', {
                                                    shown: formatNumber(
                                                        form.unread_count,
                                                        i18n.language,
                                                    ),
                                                })}
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex justify-end gap-1">
                                            {manages && (
                                                <Button variant="ghost" size="sm" asChild>
                                                    <Link
                                                        to="/forms/$formId"
                                                        params={{ formId: String(form.id) }}
                                                    >
                                                        {t('forms.edit')}
                                                    </Link>
                                                </Button>
                                            )}
                                            {manages && !(form.registered && form.available) && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-destructive hover:text-destructive"
                                                    onClick={() => setDeleting(form)}
                                                >
                                                    {t('forms.delete')}
                                                </Button>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            )}

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('forms.deleteTitle')}
                description={t('forms.deleteDescription', { name: deleting?.name ?? '' })}
                confirmLabel={t('forms.delete')}
                busy={busy}
                onConfirm={() => void confirmDelete()}
            />
        </>
    );
}
