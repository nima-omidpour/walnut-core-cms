import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { typeLabel } from '../content-types/api';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { Input } from '../../components/ui/input';
import { isSafeUrl } from '../../lib/safe-url';
import type { BuilderItem } from './menu-tree';

/** Edits one item: its text, its URL (custom links) and whether it opens in a new tab. */
export function MenuItemDialog({
    item,
    onClose,
    onSave,
}: {
    item: BuilderItem | null;
    onClose: () => void;
    onSave: (item: BuilderItem) => void;
}) {
    const { t } = useTranslation();
    return (
        <Dialog open={item !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="w-full max-w-md">
                <DialogHeader>
                    <DialogTitle>{t('menus.item.editTitle')}</DialogTitle>
                </DialogHeader>
                {item !== null && (
                    <ItemForm key={item.id} item={item} onClose={onClose} onSave={onSave} />
                )}
            </DialogContent>
        </Dialog>
    );
}

function ItemForm({
    item,
    onClose,
    onSave,
}: {
    item: BuilderItem;
    onClose: () => void;
    onSave: (item: BuilderItem) => void;
}) {
    const { t } = useTranslation();
    const [label, setLabel] = useState(item.label);
    const [url, setUrl] = useState(item.url);
    const [newTab, setNewTab] = useState(item.new_tab);
    const [errors, setErrors] = useState<{ label?: string; url?: string }>({});

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const found: { label?: string; url?: string } = {};
        if (label.trim() === '') {
            found.label = t('menus.item.labelRequired');
        }
        if (item.type === 'url' && !isSafeUrl(url.trim())) {
            found.url = t('menus.item.badUrl');
        }
        setErrors(found);
        if (found.label !== undefined || found.url !== undefined) {
            return;
        }
        onSave({ ...item, label: label.trim(), url: url.trim(), new_tab: newTab });
    };

    return (
        <form onSubmit={submit} className="space-y-3" noValidate>
            <div className="space-y-1.5">
                <label htmlFor="menu-item-label" className="block text-sm font-medium">
                    {t('menus.item.label')}
                </label>
                <Input
                    id="menu-item-label"
                    value={label}
                    maxLength={150}
                    autoFocus
                    aria-invalid={errors.label !== undefined}
                    aria-describedby={
                        errors.label !== undefined ? 'menu-item-label-error' : undefined
                    }
                    onChange={(event) => setLabel(event.target.value)}
                />
                {errors.label !== undefined && (
                    <p id="menu-item-label-error" role="alert" className="text-sm text-destructive">
                        {errors.label}
                    </p>
                )}
            </div>

            {item.type === 'url' ? (
                <div className="space-y-1.5">
                    <label htmlFor="menu-item-url" className="block text-sm font-medium">
                        {t('menus.item.url')}
                    </label>
                    <Input
                        id="menu-item-url"
                        dir="ltr"
                        value={url}
                        maxLength={2048}
                        aria-invalid={errors.url !== undefined}
                        aria-describedby={
                            errors.url !== undefined ? 'menu-item-url-error' : 'menu-item-url-hint'
                        }
                        onChange={(event) => setUrl(event.target.value)}
                    />
                    {errors.url !== undefined ? (
                        <p
                            id="menu-item-url-error"
                            role="alert"
                            className="text-sm text-destructive"
                        >
                            {errors.url}
                        </p>
                    ) : (
                        <p id="menu-item-url-hint" className="text-xs text-muted-foreground">
                            {t('menus.item.urlHint')}
                        </p>
                    )}
                </div>
            ) : (
                <div className="space-y-1 text-sm">
                    <p className="font-medium">{t('menus.item.linksTo')}</p>
                    {item.entry === null ? (
                        <p className="text-destructive">{t('menus.item.entryDeleted')}</p>
                    ) : (
                        <p>
                            {t(`menus.item.types.${item.entry.type}`, {
                                defaultValue: typeLabel(item.entry.type),
                            })}
                            : {item.entry.title}{' '}
                            <span dir="ltr" className="text-muted-foreground">
                                ({item.entry.path})
                            </span>
                        </p>
                    )}
                    <p className="text-xs text-muted-foreground">{t('menus.item.entryHint')}</p>
                </div>
            )}

            <label className="flex items-center gap-2 text-sm">
                <Checkbox checked={newTab} onChange={(event) => setNewTab(event.target.checked)} />
                {t('menus.item.newTab')}
            </label>

            <DialogFooter>
                <Button type="button" variant="outline" onClick={onClose}>
                    {t('editor.cancel')}
                </Button>
                <Button type="submit">{t('menus.item.apply')}</Button>
            </DialogFooter>
        </form>
    );
}
