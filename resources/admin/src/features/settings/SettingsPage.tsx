import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { NumberInput } from '../../components/ui/number-input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { toast } from '../../components/ui/toaster';
import { cn } from '../../lib/utils';
import type { SettingFieldData, SettingsGroupData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { useConfirmedRun } from '../auth/password-confirmation';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { UnsavedChangesGuard } from '../entries/UnsavedChangesGuard';
import { LANGUAGES_KEY } from '../languages/api';
import { useMediaPicker } from '../media/MediaPicker';
import { saveSettingsGroup, SETTINGS_KEY, settingsQuery } from './api';
import { TranslationTest } from './TranslationTest';

type Draft = Record<string, unknown>;

/** The "nothing chosen" item of a select setting. */
const NONE = '__none';

/** The order of the sections, the ones set up first on top. A module's own come after these. */
const ORDER = [
    'general',
    'reading',
    'languages',
    'login',
    'seo',
    'forms',
    'translation',
    'maintenance',
    'scripts',
    'security',
];

function place(group: SettingsGroupData): number {
    const index = ORDER.indexOf(group.name);
    return index === -1 ? ORDER.length : index;
}

/**
 * General settings (task 1.14, docs/05): one section per settings group the user may see. The
 * fields come from the server's settings registry (key, type, how to draw it); the scripts group
 * needs `settings.scripts` and password confirmation to save.
 */
export default function SettingsPage() {
    const { t } = useTranslation();
    const user = useCurrentUser();
    const canView = can(user, 'settings.view');
    const groups = useQuery({ ...settingsQuery, enabled: canView });
    const [active, setActive] = useState<string | null>(null);
    const [dirty, setDirty] = useState(false);
    const [switchTo, setSwitchTo] = useState<string | null>(null);

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    const list = [...(groups.data ?? [])].sort((a, b) => place(a) - place(b));
    const current = list.find((group) => group.name === active) ?? list[0];

    const show = (name: string) => {
        setActive(name);
        // On a small screen the section is below the list of sections, out of sight.
        if (!window.matchMedia('(min-width: 1024px)').matches) {
            window.setTimeout(() => {
                document.getElementById(`settings-${name}`)?.scrollIntoView({ block: 'start' });
            });
        }
    };

    return (
        <>
            <PageHeader title={t('settings.title')} description={t('settings.pageDescription')} />

            {groups.isPending ? (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('table.loading')}
                </p>
            ) : groups.isError ? (
                <p role="alert" className="text-sm text-destructive">
                    {t('table.error')}
                </p>
            ) : current === undefined ? (
                <p className="text-sm text-muted-foreground">{t('settings.noneVisible')}</p>
            ) : (
                <div className="grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
                    <nav
                        aria-label={t('settings.sectionsLabel')}
                        className="lg:sticky lg:top-4 lg:self-start"
                    >
                        <ul className="space-y-0.5">
                            {list.map((group) => (
                                <li key={group.name}>
                                    <button
                                        type="button"
                                        aria-current={
                                            group.name === current.name ? 'true' : undefined
                                        }
                                        onClick={() =>
                                            dirty && group.name !== current.name
                                                ? setSwitchTo(group.name)
                                                : show(group.name)
                                        }
                                        className={cn(
                                            'min-h-9 w-full rounded-md px-3 text-start text-sm',
                                            group.name === current.name
                                                ? 'bg-accent font-medium text-accent-foreground'
                                                : 'hover:bg-accent/60',
                                        )}
                                    >
                                        {t(`settings.sections.${group.name}.title`)}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </nav>

                    <SettingsSection key={current.name} group={current} onDirtyChange={setDirty} />
                </div>
            )}

            <ConfirmDialog
                open={switchTo !== null}
                onOpenChange={(open) => !open && setSwitchTo(null)}
                title={t('editor.leave.title')}
                description={t('editor.leave.description')}
                confirmLabel={t('editor.leave.leave')}
                busy={false}
                onConfirm={() => {
                    if (switchTo !== null) {
                        show(switchTo);
                    }
                    setSwitchTo(null);
                }}
            />
            <UnsavedChangesGuard when={dirty} />
        </>
    );
}

function SettingsSection({
    group,
    onDirtyChange,
}: {
    group: SettingsGroupData;
    onDirtyChange: (dirty: boolean) => void;
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const picker = useMediaPicker();
    const [draft, setDraft] = useState<Draft>({});
    const [errors, setErrors] = useState<Record<string, string>>({});

    const values: Draft = { ...group.values, ...draft };
    const dirty = Object.keys(draft).length > 0;

    useEffect(() => {
        onDirtyChange(dirty);
        return () => onDirtyChange(false);
    }, [dirty, onDirtyChange]);

    const save = useMutation({
        mutationFn: () =>
            confirmed(() =>
                saveSettingsGroup(
                    group.name,
                    Object.fromEntries(
                        Object.entries(draft).map(([key, value]) => [
                            key,
                            value === '' ? null : value,
                        ]),
                    ),
                ),
            ),
        onSuccess: (saved) => {
            setDraft({});
            setErrors({});
            queryClient.setQueryData<SettingsGroupData[]>(SETTINGS_KEY, (current) =>
                current?.map((item) => (item.name === saved.name ? saved : item)),
            );
            if (saved.name === 'languages') {
                void queryClient.invalidateQueries({ queryKey: LANGUAGES_KEY });
            }
            toast.success(t('settings.saved'));
        },
        onError: (error) => {
            // Server errors come back keyed `values.<key>`.
            const found = validationErrors(error);
            const mapped: Record<string, string> = {};
            for (const [field, messages] of Object.entries(found ?? {})) {
                mapped[field.replace(/^values\./, '')] = messages[0] ?? '';
            }
            setErrors(mapped);
            toast.error(serverMessage(error) ?? t('form.unexpected'));
        },
    });

    const change = (key: string, value: unknown) => {
        setDraft((current) => {
            const next = { ...current };
            if (value === group.values[key]) {
                delete next[key];
            } else {
                next[key] = value;
            }
            return next;
        });
    };

    return (
        <section aria-labelledby={`settings-${group.name}`} className="min-w-0 space-y-4">
            <div className="rounded-lg border bg-card p-4">
                <h2 id={`settings-${group.name}`} className="scroll-mt-24 text-base font-semibold">
                    {t(`settings.sections.${group.name}.title`)}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {t(`settings.sections.${group.name}.description`)}
                </p>
            </div>

            <form
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();
                    if (dirty) {
                        save.mutate();
                    }
                }}
                className="space-y-5 rounded-lg border bg-card p-4"
            >
                {group.fields.map((field) => (
                    <FieldRow
                        key={field.key}
                        group={group.name}
                        field={field}
                        value={values[field.key]}
                        error={errors[field.key]}
                        disabled={save.isPending}
                        onChange={(value) => change(field.key, value)}
                        onPick={async () => {
                            const [item] = (await picker.source?.pick({ multiple: false })) ?? [];
                            if (item !== undefined) {
                                change(field.key, item.id);
                            }
                        }}
                        preview={
                            field.widget === 'media' && typeof values[field.key] === 'number'
                                ? (picker.source?.thumbnail?.(values[field.key] as number) ?? null)
                                : null
                        }
                        pickerAvailable={picker.source !== null}
                    />
                ))}

                {group.name === 'scripts' && (
                    <p
                        role="note"
                        className="rounded-md bg-warning p-3 text-sm text-warning-foreground"
                    >
                        {t('settings.scripts.warning')}
                    </p>
                )}

                {dirty && (
                    <div
                        role="status"
                        className="sticky bottom-0 -mx-4 -mb-4 flex flex-wrap items-center justify-between gap-2 border-t bg-card p-3"
                    >
                        <span className="text-sm text-muted-foreground">
                            {t('settings.unsaved')}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={save.isPending}
                                onClick={() => {
                                    setDraft({});
                                    setErrors({});
                                }}
                            >
                                {t('settings.discard')}
                            </Button>
                            <Button type="submit" disabled={save.isPending}>
                                {save.isPending ? t('form.saving') : t('settings.save')}
                            </Button>
                        </div>
                    </div>
                )}
            </form>

            {group.name === 'translation' && <TranslationTest disabled={dirty} />}

            {picker.dialog}
        </section>
    );
}

function FieldRow({
    group,
    field,
    value,
    error,
    disabled,
    onChange,
    onPick,
    preview,
    pickerAvailable,
}: {
    group: string;
    field: SettingFieldData;
    value: unknown;
    error: string | undefined;
    disabled: boolean;
    onChange: (value: unknown) => void;
    onPick: () => void;
    preview: string | null;
    pickerAvailable: boolean;
}) {
    const { t } = useTranslation();
    const id = `setting-${group}-${field.key}`;
    const errorId = `${id}-error`;
    const text = typeof value === 'string' ? value : '';
    const label = t(`settings.fields.${group}.${field.key}`);
    const hint = t(`settings.hints.${group}.${field.key}`, { defaultValue: '' });

    let control;
    if (field.widget === 'switch') {
        return (
            <div className="space-y-1">
                <label className="flex items-center gap-2 text-sm font-medium">
                    <Checkbox
                        id={id}
                        checked={value === true}
                        disabled={disabled}
                        aria-describedby={error !== undefined ? errorId : undefined}
                        onChange={(event) => onChange(event.target.checked)}
                    />
                    {label}
                </label>
                {hint !== '' && <p className="text-xs text-muted-foreground">{hint}</p>}
                {error !== undefined && (
                    <p id={errorId} role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
            </div>
        );
    }

    if (field.widget === 'media') {
        control = (
            <div className="flex flex-wrap items-center gap-3">
                <div className="flex size-16 items-center justify-center overflow-hidden rounded-md border bg-muted">
                    {preview !== null ? (
                        <img src={preview} alt="" className="size-full object-cover" />
                    ) : (
                        <span className="text-xs text-muted-foreground">
                            {typeof value === 'number' ? '#' : t('settings.media.none')}
                        </span>
                    )}
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={disabled || !pickerAvailable}
                    onClick={onPick}
                >
                    {typeof value === 'number'
                        ? t('settings.media.replace')
                        : t('settings.media.choose')}
                </Button>
                {typeof value === 'number' && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        disabled={disabled}
                        onClick={() => onChange(null)}
                    >
                        {t('settings.media.remove')}
                    </Button>
                )}
                {!pickerAvailable && (
                    <p className="w-full text-xs text-muted-foreground">
                        {t('settings.media.unavailable')}
                    </p>
                )}
            </div>
        );
    } else if (field.widget === 'textarea' || field.widget === 'code') {
        control = (
            <textarea
                id={id}
                value={text}
                rows={field.widget === 'code' ? 10 : 3}
                disabled={disabled}
                dir={field.widget === 'code' ? 'ltr' : undefined}
                spellCheck={field.widget === 'code' ? false : undefined}
                aria-invalid={error !== undefined}
                aria-describedby={error !== undefined ? errorId : undefined}
                onChange={(event) => onChange(event.target.value)}
                className={cn(
                    'w-full rounded-lg border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50',
                    field.widget === 'code' && 'font-mono text-xs',
                )}
            />
        );
    } else if (field.widget === 'select') {
        // Radix Select cannot hold an empty value, so "none" has its own marker.
        const current =
            typeof value === 'number' || typeof value === 'string' ? String(value) : NONE;
        control = (
            <Select
                value={current}
                disabled={disabled}
                onValueChange={(next) => {
                    if (next === NONE) {
                        onChange(null);
                        return;
                    }
                    const option = field.options?.find((item) => String(item.value) === next);
                    onChange(option === undefined ? null : option.value);
                }}
            >
                <SelectTrigger
                    id={id}
                    aria-invalid={error !== undefined}
                    aria-describedby={error !== undefined ? errorId : undefined}
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {field.nullable && (
                        <SelectItem value={NONE}>
                            {t(`settings.none.${group}.${field.key}`, {
                                defaultValue: t('settings.noneChosen'),
                            })}
                        </SelectItem>
                    )}
                    {(field.options ?? []).map((option) => (
                        <SelectItem key={String(option.value)} value={String(option.value)}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        );
    } else if (field.widget === 'color') {
        control = (
            <div className="flex flex-wrap items-center gap-2">
                <input
                    type="color"
                    aria-label={label}
                    value={/^#[0-9a-f]{6}$/i.test(text) ? text : '#0f766e'}
                    disabled={disabled}
                    onChange={(event) => onChange(event.target.value)}
                    className="size-11 cursor-pointer rounded-md border border-input bg-card p-1"
                />
                <Input
                    id={id}
                    value={text}
                    dir="ltr"
                    maxLength={7}
                    placeholder="#"
                    disabled={disabled}
                    className="w-32 font-mono"
                    aria-invalid={error !== undefined}
                    aria-describedby={error !== undefined ? errorId : undefined}
                    onChange={(event) => onChange(event.target.value)}
                />
            </div>
        );
    } else if (field.widget === 'number') {
        control = (
            <NumberInput
                id={id}
                value={typeof value === 'number' ? String(value) : text}
                disabled={disabled}
                className="max-w-32"
                aria-invalid={error !== undefined}
                aria-describedby={error !== undefined ? errorId : undefined}
                onValueChange={(next) => onChange(next === '' ? null : Number(next))}
            />
        );
    } else {
        // Secret values are never sent back: an empty box keeps the stored value, and what is
        // typed is shown as dots.
        const dir = ['email', 'tel', 'url'].includes(field.widget) ? 'ltr' : undefined;
        control = (
            <Input
                id={id}
                type={field.secret ? 'password' : field.widget}
                dir={dir}
                value={field.secret && text === '••••' ? '' : text}
                autoComplete={field.secret ? 'new-password' : undefined}
                placeholder={field.secret && value === '••••' ? '••••' : undefined}
                disabled={disabled}
                aria-invalid={error !== undefined}
                aria-describedby={error !== undefined ? errorId : undefined}
                onChange={(event) => onChange(event.target.value)}
            />
        );
    }

    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="block text-sm font-medium">
                {label}
            </label>
            {control}
            {hint !== '' && <p className="text-xs text-muted-foreground">{hint}</p>}
            {error !== undefined && (
                <p id={errorId} role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}
