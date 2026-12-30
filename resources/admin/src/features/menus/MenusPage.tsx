import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { toast } from '../../components/ui/toaster';
import { displayDigits } from '../../lib/digits';
import type {
    LanguageData,
    Locale,
    MenuData,
    MenuLocationData,
    MenuSummaryData,
} from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { UnsavedChangesGuard } from '../entries/UnsavedChangesGuard';
import { useSiteLanguages } from '../languages/api';
import { AddLinksPanel } from './AddLinksPanel';
import {
    deleteMenu,
    MENUS_KEY,
    menuLocationsQuery,
    menuQuery,
    menusQuery,
    saveMenuItems,
    updateMenu,
} from './api';
import { MenuDialog } from './MenuDialog';
import { MenuItemDialog } from './MenuItemDialog';
import { removeItem, samePayload, toBuilderItems, toPayload, type BuilderItem } from './menu-tree';
import { MenuTree } from './MenuTree';

const NONE = '__none__';

/**
 * Menus (task 1.13, docs/05 "Site appearance"): the theme's menu locations with the menu each
 * shows, and the builder for one menu: add pages, posts and custom links, arrange them by drag
 * and drop (up to three levels), then save the whole menu at once.
 */
export default function MenusPage() {
    const { t } = useTranslation();
    const user = useCurrentUser();
    const canManage = can(user, 'menus.manage');
    const queryClient = useQueryClient();

    const menus = useQuery({ ...menusQuery, enabled: canManage });
    const locations = useQuery({ ...menuLocationsQuery, enabled: canManage });
    const [chosenId, setChosenId] = useState<number | null>(null);
    const [dialog, setDialog] = useState<'create' | 'settings' | null>(null);
    const [deleting, setDeleting] = useState(false);
    const [dirty, setDirty] = useState(false);
    const [switchTo, setSwitchTo] = useState<number | null>(null);

    const list = menus.data ?? [];
    const languages = useSiteLanguages();
    /** " (العربية)" after a menu's name, on a site with several languages. */
    const languageNote = (locale: Locale) => {
        const language = languages.find((item) => item.code === locale);
        return language === undefined ? '' : ` (${language.label})`;
    };
    // Starts with the menu visitors see first: the main language's, in the theme's first place.
    const mainMenus =
        languages.length === 0 ? list : list.filter((menu) => menu.locale === languages[0]?.code);
    const current =
        list.find((menu) => menu.id === chosenId) ??
        mainMenus.find((menu) => menu.location === locations.data?.[0]?.key) ??
        mainMenus[0] ??
        list[0];

    const refresh = () => queryClient.invalidateQueries({ queryKey: MENUS_KEY });

    const remove = useMutation({
        mutationFn: (id: number) => deleteMenu(id),
        onSuccess: async () => {
            setDeleting(false);
            setChosenId(null);
            setDirty(false);
            toast.success(t('menus.deleted'));
            await refresh();
        },
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    const choose = (id: number) => {
        if (dirty && id !== current?.id) {
            setSwitchTo(id);
            return;
        }
        setChosenId(id);
    };

    if (!canManage) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    return (
        <>
            <PageHeader
                title={t('menus.title')}
                description={t('menus.pageDescription')}
                actions={
                    <Button variant="outline" onClick={() => setDialog('create')}>
                        <Plus className="size-[18px]" aria-hidden="true" />
                        {t('menus.create')}
                    </Button>
                }
            />

            {menus.isPending || locations.isPending ? (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('table.loading')}
                </p>
            ) : menus.isError || locations.isError ? (
                <p role="alert" className="text-sm text-destructive">
                    {t('table.error')}
                </p>
            ) : (
                <div className="space-y-6">
                    {languages.length === 0 ? (
                        <LocationsCard
                            locations={locations.data}
                            menus={list}
                            onAssigned={() => void refresh()}
                        />
                    ) : (
                        languages.map((language) => (
                            <LocationsCard
                                key={language.code}
                                language={language}
                                locations={locations.data}
                                menus={list.filter((menu) => menu.locale === language.code)}
                                onAssigned={() => void refresh()}
                            />
                        ))
                    )}

                    {current === undefined ? (
                        <div className="rounded-lg border border-dashed p-10 text-center">
                            <p className="mb-3 text-sm text-muted-foreground">{t('menus.none')}</p>
                            <Button onClick={() => setDialog('create')}>
                                <Plus className="size-[18px]" aria-hidden="true" />
                                {t('menus.create')}
                            </Button>
                        </div>
                    ) : (
                        <>
                            <div className="flex flex-wrap items-end gap-2">
                                <div className="w-64 space-y-1.5">
                                    <label
                                        id="menu-pick-label"
                                        className="block text-sm font-medium"
                                    >
                                        {t('menus.editing')}
                                    </label>
                                    <Select
                                        value={String(current.id)}
                                        onValueChange={(value) => choose(Number(value))}
                                    >
                                        <SelectTrigger aria-labelledby="menu-pick-label">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {list.map((menu) => (
                                                <SelectItem key={menu.id} value={String(menu.id)}>
                                                    {menu.name}
                                                    {languageNote(menu.locale)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <Button variant="outline" onClick={() => setDialog('settings')}>
                                    <Pencil className="size-4" aria-hidden="true" />
                                    {t('menus.settings')}
                                </Button>
                                <Button
                                    variant="ghost"
                                    className="text-destructive"
                                    onClick={() => setDeleting(true)}
                                >
                                    <Trash2 className="size-4" aria-hidden="true" />
                                    {t('menus.delete')}
                                </Button>
                            </div>

                            <MenuEditorLoader
                                key={current.id}
                                menuId={current.id}
                                canSearchEntries={can(user, 'content.view')}
                                onDirtyChange={(changed) => {
                                    setDirty(changed);
                                    // Moving a place to another menu must not swap the edited one.
                                    setChosenId(current.id);
                                }}
                            />
                        </>
                    )}
                </div>
            )}

            <MenuDialog
                open={dialog !== null}
                menu={dialog === 'settings' ? (current ?? null) : null}
                menus={list}
                locations={locations.data ?? []}
                onClose={() => setDialog(null)}
                onSaved={(saved) => {
                    const created = dialog === 'create';
                    setDialog(null);
                    toast.success(created ? t('menus.created') : t('menus.saved'));
                    if (created) {
                        choose(saved.id);
                    }
                    void refresh();
                }}
            />
            <ConfirmDialog
                open={deleting}
                onOpenChange={setDeleting}
                title={t('menus.deleteTitle', { name: current?.name ?? '' })}
                description={t('menus.deleteDescription')}
                confirmLabel={t('menus.delete')}
                busy={remove.isPending}
                onConfirm={() => current !== undefined && remove.mutate(current.id)}
            />
            <ConfirmDialog
                open={switchTo !== null}
                onOpenChange={(open) => !open && setSwitchTo(null)}
                title={t('editor.leave.title')}
                description={t('editor.leave.description')}
                confirmLabel={t('editor.leave.leave')}
                busy={false}
                onConfirm={() => {
                    setDirty(false);
                    setChosenId(switchTo);
                    setSwitchTo(null);
                }}
            />
            <UnsavedChangesGuard when={dirty} />
        </>
    );
}

/** Which menu each theme location shows; changing it moves the location to that menu. */
function LocationsCard({
    language,
    locations,
    menus,
    onAssigned,
}: {
    /** On a site with several languages: the one whose pages this is about. */
    language?: LanguageData;
    locations: MenuLocationData[];
    /** The menus of that language. */
    menus: MenuSummaryData[];
    onAssigned: () => void;
}) {
    const { t } = useTranslation();
    const headingId = `menu-locations-${language?.code ?? 'all'}`;
    const holder = (location: MenuLocationData) =>
        menus.find((menu) => menu.location === location.key)?.id ?? null;
    const assign = useMutation({
        mutationFn: async ({
            location,
            menuId,
        }: {
            location: MenuLocationData;
            menuId: number | null;
        }) => {
            if (menuId !== null) {
                await updateMenu(menuId, { location: location.key });
                return;
            }
            const current = holder(location);
            if (current !== null) {
                await updateMenu(current, { location: null });
            }
        },
        onSuccess: () => {
            toast.success(t('menus.locationSaved'));
            onAssigned();
        },
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    return (
        <section aria-labelledby={headingId} className="rounded-lg border bg-card p-4">
            <h2 id={headingId} className="text-base font-semibold">
                {language === undefined
                    ? t('menus.locations')
                    : t('menus.locationsIn', { language: language.label })}
            </h2>
            <p className="mb-3 text-sm text-muted-foreground">{t('menus.locationsDescription')}</p>
            {locations.length === 0 ? (
                <p className="text-sm text-muted-foreground">{t('menus.noLocations')}</p>
            ) : (
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {locations.map((location) => (
                        <div key={location.key} className="space-y-1.5">
                            <label
                                id={`${headingId}-${location.key}`}
                                className="block text-sm font-medium"
                            >
                                {location.label}
                            </label>
                            <Select
                                value={String(holder(location) ?? NONE)}
                                disabled={assign.isPending}
                                onValueChange={(value) =>
                                    assign.mutate({
                                        location,
                                        menuId: value === NONE ? null : Number(value),
                                    })
                                }
                            >
                                <SelectTrigger aria-labelledby={`${headingId}-${location.key}`}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NONE}>{t('menus.noMenu')}</SelectItem>
                                    {menus.map((menu) => (
                                        <SelectItem key={menu.id} value={String(menu.id)}>
                                            {menu.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    ))}
                </div>
            )}
        </section>
    );
}

function MenuEditorLoader({
    menuId,
    canSearchEntries,
    onDirtyChange,
}: {
    menuId: number;
    canSearchEntries: boolean;
    onDirtyChange: (dirty: boolean) => void;
}) {
    const { t } = useTranslation();
    const menu = useQuery(menuQuery(menuId));
    if (menu.isPending) {
        return (
            <p role="status" className="text-sm text-muted-foreground">
                {t('table.loading')}
            </p>
        );
    }
    if (menu.isError) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('table.error')}
            </p>
        );
    }
    return (
        <MenuEditor
            menu={menu.data}
            canSearchEntries={canSearchEntries}
            onDirtyChange={onDirtyChange}
        />
    );
}

function MenuEditor({
    menu,
    canSearchEntries,
    onDirtyChange,
}: {
    menu: MenuData;
    canSearchEntries: boolean;
    onDirtyChange: (dirty: boolean) => void;
}) {
    const { t, i18n } = useTranslation();
    const queryClient = useQueryClient();
    const [saved, setSaved] = useState(() => toBuilderItems(menu.items));
    const [items, setItems] = useState(saved);
    const [editing, setEditing] = useState<BuilderItem | null>(null);
    const dirty = !samePayload(items, saved);

    const change = (next: BuilderItem[]) => {
        setItems(next);
        onDirtyChange(!samePayload(next, saved));
    };

    const save = useMutation({
        mutationFn: () => saveMenuItems(menu.id, toPayload(items)),
        onSuccess: async (result) => {
            const fresh = toBuilderItems(result.items);
            setSaved(fresh);
            setItems(fresh);
            onDirtyChange(false);
            queryClient.setQueryData(menuQuery(menu.id).queryKey, result);
            toast.success(t('menus.builder.saved'));
            await queryClient.invalidateQueries({ queryKey: MENUS_KEY });
        },
        onError: (error) => {
            // Errors name the item by its place in the list: items.3.url.
            const found = validationErrors(error);
            const [field, messages] = Object.entries(found ?? {})[0] ?? [];
            const index = field === undefined ? -1 : Number(field.split('.')[1]);
            const label = items[index]?.label;
            const message = messages?.[0] ?? serverMessage(error) ?? t('form.unexpected');
            toast.error(label === undefined ? message : `«${label}»: ${message}`);
        },
    });

    return (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <AddLinksPanel
                locale={menu.locale}
                canSearchEntries={canSearchEntries}
                disabled={save.isPending}
                onAdd={(added) => change([...items, ...added])}
            />

            <section aria-labelledby="menu-structure" className="min-w-0 space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="menu-structure" className="text-base font-semibold">
                            {t('menus.builder.title', { name: menu.name })}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t('menus.builder.hint', {
                                count: displayDigits(items.length, i18n.language),
                            })}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        {dirty && (
                            <span className="text-sm text-muted-foreground" role="status">
                                {t('menus.builder.unsaved')}
                            </span>
                        )}
                        {dirty && (
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={save.isPending}
                                onClick={() => change(saved)}
                            >
                                {t('menus.builder.discard')}
                            </Button>
                        )}
                        <Button
                            type="button"
                            disabled={!dirty || save.isPending}
                            onClick={() => save.mutate()}
                        >
                            {save.isPending ? t('form.saving') : t('menus.builder.save')}
                        </Button>
                    </div>
                </div>

                <MenuTree
                    items={items}
                    busy={save.isPending}
                    onChange={change}
                    onEdit={setEditing}
                    onRemove={(item) => change(removeItem(items, item.id))}
                />
            </section>

            <MenuItemDialog
                item={editing}
                onClose={() => setEditing(null)}
                onSave={(updated) => {
                    change(items.map((item) => (item.id === updated.id ? updated : item)));
                    setEditing(null);
                }}
            />
        </div>
    );
}
