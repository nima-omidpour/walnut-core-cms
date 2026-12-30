import { useId, useState, type FormEvent } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { RotateCcw } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { toast } from '../../components/ui/toaster';
import type { ThemeSettingData } from '../../types/generated';
import { UnsavedChangesGuard } from '../entries/UnsavedChangesGuard';
import { appearanceQuery, saveThemeSettings } from './api';

type Values = Record<string, string | boolean>;

const HEX = /^#[0-9a-fA-F]{6}$/;

/**
 * The fields a theme declares in theme.json, drawn by type. Only changed fields are sent; the
 * server checks every value against the declaration.
 */
export function ThemeSettingsForm({
    theme,
    settings,
}: {
    theme: string;
    settings: ThemeSettingData[];
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const [edited, setEdited] = useState<Values>({});
    const [errors, setErrors] = useState<Record<string, string[]>>({});
    const [saving, setSaving] = useState(false);

    const valueOf = (setting: ThemeSettingData) => edited[setting.key] ?? setting.value;
    const changes: Values = Object.fromEntries(
        settings
            .filter((setting) => valueOf(setting) !== setting.value)
            .map((setting) => [setting.key, valueOf(setting)]),
    );
    const dirty = Object.keys(changes).length > 0;

    async function save(event: FormEvent) {
        event.preventDefault();
        setSaving(true);
        setErrors({});
        try {
            const data = await saveThemeSettings(theme, changes);
            queryClient.setQueryData(appearanceQuery.queryKey, data);
            setEdited({});
            toast.success(t('appearance.saved'));
        } catch (caught) {
            setErrors(validationErrors(caught) ?? {});
            toast.error(serverMessage(caught) ?? t('appearance.failed'));
        } finally {
            setSaving(false);
        }
    }

    return (
        <form onSubmit={(event) => void save(event)} className="space-y-5">
            {settings.map((setting) => (
                <SettingField
                    key={setting.key}
                    setting={setting}
                    value={valueOf(setting)}
                    error={errors[`values.${setting.key}`]?.[0]}
                    onChange={(value) =>
                        setEdited((current) => ({ ...current, [setting.key]: value }))
                    }
                />
            ))}
            <Button type="submit" disabled={!dirty || saving} aria-busy={saving}>
                {t('common.save')}
            </Button>
            <UnsavedChangesGuard when={dirty} />
        </form>
    );
}

function SettingField({
    setting,
    value,
    error,
    onChange,
}: {
    setting: ThemeSettingData;
    value: string | boolean;
    error?: string;
    onChange: (value: string | boolean) => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const text = typeof value === 'string' ? value : '';
    const described = error === undefined ? undefined : `${id}-error`;

    return (
        <div className="space-y-1.5">
            {setting.type === 'boolean' ? (
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={value === true}
                        onChange={(event) => onChange(event.target.checked)}
                    />
                    {setting.label}
                </label>
            ) : (
                <label htmlFor={id} className="block text-sm font-medium">
                    {setting.label}
                </label>
            )}

            {setting.type === 'color' && (
                <div className="flex flex-wrap items-center gap-2">
                    <input
                        type="color"
                        aria-label={setting.label}
                        value={HEX.test(text) ? text : String(setting.default)}
                        onChange={(event) => onChange(event.target.value)}
                        className="size-11 cursor-pointer rounded-md border border-input bg-card p-1"
                    />
                    <Input
                        id={id}
                        value={text}
                        onChange={(event) => onChange(event.target.value)}
                        dir="ltr"
                        maxLength={7}
                        className="w-32 font-mono"
                        aria-invalid={error !== undefined}
                        aria-describedby={described}
                    />
                    {value !== setting.default && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => onChange(setting.default)}
                        >
                            <RotateCcw className="size-4" aria-hidden="true" />
                            {t('appearance.reset')}
                        </Button>
                    )}
                </div>
            )}

            {setting.type === 'select' && (
                <Select value={text} onValueChange={onChange}>
                    <SelectTrigger id={id} aria-describedby={described}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {setting.options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}

            {setting.type === 'text' && (
                <Input
                    id={id}
                    value={text}
                    onChange={(event) => onChange(event.target.value)}
                    maxLength={300}
                    aria-invalid={error !== undefined}
                    aria-describedby={described}
                />
            )}

            {error !== undefined && (
                <p id={`${id}-error`} role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}
