import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { Input } from '../../components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import type { Locale, MenuData, MenuLocationData, MenuSummaryData } from '../../types/generated';
import { useSiteLanguages } from '../languages/api';
import { createMenu, updateMenu } from './api';

const NONE = '__none__';

/**
 * Creates a menu or renames one and chooses its theme location. A location already used by
 * another menu moves to this one (the dialog says so).
 */
export function MenuDialog({
    open,
    menu,
    menus,
    locations,
    onClose,
    onSaved,
}: {
    open: boolean;
    /** null creates a new menu. */
    menu: MenuSummaryData | null;
    menus: MenuSummaryData[];
    locations: MenuLocationData[];
    onClose: () => void;
    onSaved: (menu: MenuData) => void;
}) {
    const { t } = useTranslation();
    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="w-full max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {menu === null ? t('menus.create') : t('menus.settings')}
                    </DialogTitle>
                    <DialogDescription>{t('menus.dialogDescription')}</DialogDescription>
                </DialogHeader>
                {open && (
                    <MenuForm
                        menu={menu}
                        menus={menus}
                        locations={locations}
                        onClose={onClose}
                        onSaved={onSaved}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

function MenuForm({
    menu,
    menus,
    locations,
    onClose,
    onSaved,
}: {
    menu: MenuSummaryData | null;
    menus: MenuSummaryData[];
    locations: MenuLocationData[];
    onClose: () => void;
    onSaved: (menu: MenuData) => void;
}) {
    const { t } = useTranslation();
    const [name, setName] = useState(menu?.name ?? '');
    const languages = useSiteLanguages();
    const [chosenLocale, setLocale] = useState<Locale | null>(menu?.locale ?? null);
    const locale = chosenLocale ?? languages.find((language) => language.main)?.code;
    const [location, setLocation] = useState(menu?.location ?? NONE);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);

    const takenFrom = menus.find(
        (item) =>
            item.location === location &&
            item.id !== menu?.id &&
            (locale === undefined || item.locale === locale),
    );
    // A location the active theme no longer has stays until another is chosen.
    const unknown = menu?.location != null && !locations.some((item) => item.key === menu.location);

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        if (name.trim() === '') {
            setErrors({ name: t('menus.nameRequired') });
            return;
        }
        setBusy(true);
        try {
            const input = {
                name: name.trim(),
                locale,
                location: location === NONE ? null : location,
            };
            onSaved(menu === null ? await createMenu(input) : await updateMenu(menu.id, input));
        } catch (failure) {
            const found = validationErrors(failure);
            setErrors({
                name: found?.name?.[0] ?? '',
                location: found?.location?.[0] ?? '',
                form: found === null ? (serverMessage(failure) ?? t('form.unexpected')) : '',
            });
        } finally {
            setBusy(false);
        }
    };

    const error = (key: string) =>
        errors[key] !== undefined && errors[key] !== '' ? (
            <p id={`menu-${key}-error`} role="alert" className="text-sm text-destructive">
                {errors[key]}
            </p>
        ) : null;

    return (
        <form onSubmit={(event) => void submit(event)} className="space-y-3" noValidate>
            <div className="space-y-1.5">
                <label htmlFor="menu-name" className="block text-sm font-medium">
                    {t('menus.name')}
                </label>
                <Input
                    id="menu-name"
                    value={name}
                    maxLength={100}
                    autoFocus
                    aria-invalid={Boolean(errors.name)}
                    aria-describedby={errors.name ? 'menu-name-error' : undefined}
                    onChange={(event) => setName(event.target.value)}
                />
                {error('name')}
            </div>
            {languages.length > 0 && locale !== undefined && (
                <div className="space-y-1.5">
                    <label id="menu-locale-label" className="block text-sm font-medium">
                        {t('menus.language')}
                    </label>
                    <Select value={locale} onValueChange={(value) => setLocale(value as Locale)}>
                        <SelectTrigger aria-labelledby="menu-locale-label">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {languages.map((language) => (
                                <SelectItem key={language.code} value={language.code}>
                                    {language.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}
            <div className="space-y-1.5">
                <label id="menu-location-label" className="block text-sm font-medium">
                    {t('menus.location')}
                </label>
                <Select value={location} onValueChange={setLocation}>
                    <SelectTrigger aria-labelledby="menu-location-label">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={NONE}>{t('menus.noLocation')}</SelectItem>
                        {locations.map((item) => (
                            <SelectItem key={item.key} value={item.key}>
                                {item.label}
                            </SelectItem>
                        ))}
                        {unknown && menu?.location != null && (
                            <SelectItem value={menu.location}>
                                {t('menus.unknownLocation', { key: menu.location })}
                            </SelectItem>
                        )}
                    </SelectContent>
                </Select>
                {takenFrom !== undefined && (
                    <p className="text-xs text-muted-foreground">
                        {t('menus.locationTaken', { name: takenFrom.name })}
                    </p>
                )}
                {error('location')}
            </div>
            {error('form')}
            <DialogFooter>
                <Button type="button" variant="outline" onClick={onClose}>
                    {t('editor.cancel')}
                </Button>
                <Button type="submit" disabled={busy}>
                    {busy ? t('form.saving') : t('common.save')}
                </Button>
            </DialogFooter>
        </form>
    );
}
