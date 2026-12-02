import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { FormField, InputField, NumberField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toLatinDigits } from '../../lib/digits';
import type { RoleData } from '../../types/generated';
import { useConfirmedRun } from '../auth/password-confirmation';
import { createRole, permissionGroupsQuery, updateRole, type RoleInput } from '../users/api';
import { PermissionMatrix } from './PermissionMatrix';

export const roleSchema = z.object({
    name: z.string().trim().min(1, 'نام نقش را وارد کنید.').max(50, 'نام نقش بیش از ۵۰ نویسه است.'),
    level: z
        .string()
        .refine((value) => /^\d+$/.test(toLatinDigits(value.trim())), 'سطح باید عدد باشد.')
        .refine((value) => {
            const level = Number(toLatinDigits(value.trim()));
            return level >= 1 && level <= 99;
        }, 'سطح باید بین ۱ و ۹۹ باشد.'),
    permissions: z.array(z.string()),
});

type FormValues = z.output<typeof roleSchema>;

export type RoleFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Undefined to create a role. */
    role?: RoleData;
};

export function RoleFormDialog({ open, onOpenChange, role }: RoleFormDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] w-full max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {role === undefined ? t('roles.create') : t('roles.edit')}
                    </DialogTitle>
                    <DialogDescription>{t('roles.formDescription')}</DialogDescription>
                </DialogHeader>
                <RoleFormBody role={role} onDone={() => onOpenChange(false)} />
            </DialogContent>
        </Dialog>
    );
}

function RoleFormBody({ role, onDone }: { role?: RoleData; onDone: () => void }) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const groups = useQuery(permissionGroupsQuery);

    const form = useZodForm(roleSchema, {
        defaultValues: {
            name: role?.name ?? '',
            level: role === undefined ? '1' : String(role.level),
            permissions: role?.permissions ?? [],
        },
    });

    async function save(values: FormValues) {
        const input: RoleInput = {
            name: values.name,
            level: Number(toLatinDigits(values.level.trim())),
            permissions: [...values.permissions].sort(),
        };

        if (role === undefined) {
            await confirmed(() => createRole(input));
        } else {
            await confirmed(() => updateRole(role.id, { ...input, updated_at: role.updated_at }));
        }

        await queryClient.invalidateQueries({ queryKey: ['roles'] });
        onDone();
    }

    return (
        <Form form={form} onSubmit={save}>
            <div className="grid gap-4 sm:grid-cols-2">
                <InputField name="name" label={t('roles.name')} dir="ltr" required />
                <NumberField
                    name="level"
                    label={t('roles.level')}
                    description={t('roles.levelHint')}
                    required
                />
            </div>
            <FormField name="permissions" label={t('roles.permissions')}>
                {({ value, onChange, ...aria }) =>
                    groups.isPending ? (
                        <p role="status" className="text-sm text-muted-foreground">
                            {t('table.loading')}
                        </p>
                    ) : (
                        <PermissionMatrix
                            groups={groups.data ?? []}
                            value={Array.isArray(value) ? (value as string[]) : []}
                            onChange={onChange}
                            {...aria}
                        />
                    )
                }
            </FormField>
            <SubmitButton className="w-full">{t('common.save')}</SubmitButton>
        </Form>
    );
}
