import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { CheckboxField, FormField, InputField, SelectField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import { Checkbox } from '../../components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toast } from '../../components/ui/toaster';
import { toLatinDigits } from '../../lib/digits';
import type { UserData } from '../../types/generated';
import { useConfirmedRun } from '../auth/password-confirmation';
import { roleLabel } from '../roles/labels';
import { ResetUserTwoFactor } from '../two-factor/ResetUserTwoFactor';
import { createUser, updateUser, type RoleOption, type UserInput } from './api';
import { DeleteUser } from './DeleteUser';

const MOBILE = /^09\d{9}$/;

/** Same minimum as the server's PasswordPolicy::MIN_LENGTH (docs/07). */
const PASSWORD_MIN_LENGTH = 12;

/** Validation messages are Persian; the password rule mirrors the server's policy minimum. */
export function userSchema(mode: 'create' | 'edit') {
    return z.object({
        name: z.string().trim().min(1, 'نام را وارد کنید.').max(255, 'نام بیش از حد طولانی است.'),
        email: z.string().trim().min(1, 'ایمیل را وارد کنید.').email('ایمیل معتبر نیست.'),
        mobile: z
            .string()
            .trim()
            .refine(
                (value) => value === '' || MOBILE.test(toLatinDigits(value)),
                'شماره موبایل معتبر نیست.',
            ),
        locale: z.enum(['fa', 'en']),
        is_active: z.boolean(),
        roles: z.array(z.number()).min(1, 'حداقل یک نقش انتخاب کنید.'),
        password: z
            .string()
            .refine(
                (value) =>
                    mode === 'create'
                        ? value.length >= PASSWORD_MIN_LENGTH
                        : value === '' || value.length >= PASSWORD_MIN_LENGTH,
                'گذرواژه باید حداقل ۱۲ نویسه باشد.',
            ),
    });
}

type FormValues = z.output<ReturnType<typeof userSchema>>;

export type UserFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Undefined to create a user. */
    user?: UserData;
    roles: RoleOption[];
};

export function UserFormDialog({ open, onOpenChange, user, roles }: UserFormDialogProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {user === undefined ? t('users.create') : t('users.edit')}
                    </DialogTitle>
                    <DialogDescription>{t('users.formDescription')}</DialogDescription>
                </DialogHeader>
                <UserFormBody user={user} roles={roles} onDone={() => onOpenChange(false)} />
            </DialogContent>
        </Dialog>
    );
}

function UserFormBody({
    user,
    roles,
    onDone,
}: {
    user?: UserData;
    roles: RoleOption[];
    onDone: () => void;
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const mode = user === undefined ? 'create' : 'edit';

    const form = useZodForm(userSchema(mode), {
        defaultValues: {
            name: user?.name ?? '',
            email: user?.email ?? '',
            mobile: user?.mobile ?? '',
            locale: user?.locale === 'en' ? 'en' : 'fa',
            is_active: user?.is_active ?? true,
            roles: user?.roles.map((role) => role.id) ?? [],
            password: '',
        },
    });

    async function save(values: FormValues) {
        const input: UserInput = {
            name: values.name,
            email: values.email,
            mobile: values.mobile === '' ? null : toLatinDigits(values.mobile),
            locale: values.locale,
            is_active: values.is_active,
            roles: values.roles,
        };

        if (user === undefined) {
            await confirmed(() => createUser({ ...input, password: values.password }));
        } else {
            // Sending updated_at lets the server refuse (409) to overwrite a newer save.
            await confirmed(() =>
                updateUser(user.id, {
                    ...input,
                    ...(values.password === '' ? {} : { password: values.password }),
                    updated_at: user.updated_at,
                }),
            );
        }

        await queryClient.invalidateQueries({ queryKey: ['users'] });
        toast.success(t('common.saved'));
        onDone();
    }

    return (
        <Form form={form} onSubmit={save}>
            <InputField name="name" label={t('users.name')} required autoComplete="name" />
            <InputField
                name="email"
                label={t('users.email')}
                type="email"
                dir="ltr"
                autoComplete="email"
                required
            />
            <InputField
                name="mobile"
                label={t('users.mobile')}
                dir="ltr"
                description={t('users.mobileHint')}
            />
            <SelectField
                name="locale"
                label={t('users.locale')}
                options={[
                    { value: 'fa', label: t('language.fa') },
                    { value: 'en', label: t('language.en') },
                ]}
            />
            <FormField name="roles" label={t('users.roles')} required>
                {({ value, onChange, id, ...aria }) => {
                    const selected = Array.isArray(value) ? (value as number[]) : [];
                    return (
                        <div className="grid grid-cols-2 gap-2" id={id} {...aria}>
                            {roles.map((role) => (
                                <label
                                    key={role.id}
                                    className="flex min-h-9 items-center gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={selected.includes(role.id)}
                                        onChange={(event) =>
                                            onChange(
                                                event.target.checked
                                                    ? [...selected, role.id]
                                                    : selected.filter((id) => id !== role.id),
                                            )
                                        }
                                    />
                                    {roleLabel(role.name, t)}
                                </label>
                            ))}
                        </div>
                    );
                }}
            </FormField>
            <CheckboxField name="is_active" label={t('users.active')} />
            <InputField
                name="password"
                label={mode === 'create' ? t('auth.password') : t('users.newPassword')}
                type="password"
                autoComplete="new-password"
                dir="ltr"
                required={mode === 'create'}
                description={mode === 'create' ? t('users.passwordHint') : t('users.passwordKeep')}
            />
            {user?.two_factor_enabled === true && (
                <ResetUserTwoFactor user={user} onDone={onDone} />
            )}
            <SubmitButton className="w-full">{t('common.save')}</SubmitButton>
            {user !== undefined && <DeleteUser user={user} onDone={onDone} />}
        </Form>
    );
}
