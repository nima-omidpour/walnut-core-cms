import { useDocumentTitle } from '../../lib/use-document-title';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import {
    ArrowRight,
    Eye,
    History,
    PanelLeftClose,
    PanelLeftOpen,
    LayoutTemplate,
    SlidersHorizontal,
    X,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import {
    FormProvider,
    useFormContext,
    useFormState,
    useWatch,
    type FieldValues,
    type UseFormReturn,
} from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { useZodForm } from '../../components/form/use-zod-form';
import { applyServerErrors, serverMessage } from '../../components/form/server-errors';
import { ThemeToggle } from '../../components/theme-toggle';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { toast } from '../../components/ui/toaster';
import { displayDigits, formatNumber } from '../../lib/digits';
import { timeOfDay } from '../../lib/jalali';
import type {
    BlockTypeData,
    CurrentUserData,
    EntryAutosaveData,
    ContentTypeData,
    EntryData,
    LibraryItemData,
    Locale,
    TaxonomyData,
    TranslationStateData,
} from '../../types/generated';
import { can } from '../auth/current-user';
import { editorType, type EntryType } from '../content-types/api';
import { BlockDocumentEditor } from '../blocks/BlockDocumentEditor';
import { SaveReusableDialog } from '../blocks/SaveReusableDialog';
import { cloneWithNewIds } from '../blocks/operations';
import { createLibraryItem, libraryKeys, libraryQuery } from '../library/api';
import type { MediaSource } from '../blocks/context';
import { loadBlocks } from '../blocks/schema';
import type { BlockNode } from '../blocks/types';
import {
    autosaveEntry,
    createEntry,
    createTranslation,
    createPreviewLink,
    discardAutosave,
    entryKeys,
    entryQuery,
    isEditConflict,
    markTranslationCurrent,
    runEntryAction,
    scheduleEntry,
    translateAutomatically,
    autosaveQuery,
    translationsQuery,
    trashEntry,
    updateEntry,
} from './api';
import { DetailsSheet } from '../media/DetailsSheet';
import { useMediaQuery } from '../../lib/use-media-query';
import { EditorSidebar } from './EditorSidebar';
import { useSiteLanguages } from '../languages/api';
import { EntryStatusBadge } from './EntryStatusBadge';
import { LanguageSection } from './LanguageSection';
import {
    emptyEntryFormFor,
    entryFormSchema,
    formValuesFromAutosave,
    formValuesFromEntry,
    toEntryInput,
    type EntryFormValues,
} from './form';
import { FieldGroups } from './FieldGroups';
import { PublishDialog, publishPlan } from './PublishDialog';
import { RevisionsDialog } from './RevisionsDialog';
import { readingMinutes, wordCount } from './text-stats';
import { UnsavedChangesGuard } from './UnsavedChangesGuard';
import { UpToDateQuestion } from './UpToDateQuestion';
import { useAutosave } from './use-autosave';
import { mayBeUpToDate, useTranslations } from './use-translations';

type SaveStatus =
    | { kind: 'idle' }
    | { kind: 'saving' }
    | { kind: 'saved'; at: string; copy: boolean }
    | { kind: 'failed' };

export type EntryEditorProps = {
    /** The entry to edit, or null to write a new one of `type`. */
    entry: EntryData | null;
    type: EntryType;
    /**
     * The entry's content type, which decides its own fields, taxonomies and templates (task
     * 3.2). Without it the built-in definition of `type` is used.
     */
    contentType?: ContentTypeData;
    /** The signed-in user's autosaved copy of this entry, if any. */
    autosave: EntryAutosaveData | null;
    definitions: ReadonlyMap<string, BlockTypeData>;
    taxonomies: TaxonomyData[];
    user: CurrentUserData;
    media?: MediaSource | null;
    /** Called when a new entry is first saved, before the URL changes to its id. */
    onCreated?: (entry: EntryData) => void;
};

/**
 * The entry editor (docs/05): blocks in a 720 px writing column, a top bar (back, status and
 * "Saved hh:mm", theme, preview, side panel toggle, "Publish…") and the side panel. Changes
 * autosave every 30 seconds: into the entry for drafts, into the user's own copy for published
 * and scheduled entries. Leaving with unsaved changes asks first; a 409 stops saving and says
 * that someone else saved the entry.
 */
export function EntryEditor({
    entry: loadedEntry,
    type,
    contentType: givenType,
    autosave,
    definitions,
    taxonomies,
    user,
    media = null,
    onCreated,
}: EntryEditorProps) {
    const { t, i18n } = useTranslation();
    const lang = i18n.language;
    const queryClient = useQueryClient();
    const navigate = useNavigate();

    const [entry, setEntryState] = useState<EntryData | null>(loadedEntry);
    const contentType = givenType ?? editorType([], entry?.type ?? type);
    const declared = useMemo(
        () => contentType.fields.map((field) => field.name),
        [contentType.fields],
    );
    // Back and "deleted" lead to the list of this kind of entry, not to the dashboard.
    const list =
        contentType.name === 'page'
            ? { to: '/pages' as const }
            : contentType.name === 'post' || contentType.built_in
              ? { to: '/posts' as const }
              : { to: '/content/$type' as const, params: { type: contentType.name } };
    // Read by saves that are already running, so they always send the latest updated_at.
    const entryRef = useRef(entry);
    const [status, setStatus] = useState<SaveStatus>({ kind: 'idle' });
    const [conflict, setConflict] = useState(false);
    const [copy, setCopy] = useState<EntryAutosaveData | null>(autosave);
    const [copyOffered, setCopyOffered] = useState(autosave !== null);
    const [sidebarOpen, setSidebarOpen] = useState(true);
    // On a phone the settings open in a bottom sheet instead of stacking under the text.
    const wide = useMediaQuery('(min-width: 768px)');
    const [sheetOpen, setSheetOpen] = useState(false);
    const [publishOpen, setPublishOpen] = useState(false);
    const [trashOpen, setTrashOpen] = useState(false);
    const [revisionsOpen, setRevisionsOpen] = useState(false);
    const [templateOpen, setTemplateOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const saving = useRef<Promise<EntryData> | null>(null);

    // On a site with several languages (ADR 0020); empty otherwise.
    const languages = useSiteLanguages();
    const [newLocale, setNewLocale] = useState<Locale | null>(null);
    const locale = entry?.locale ?? newLocale ?? languages.find((language) => language.main)?.code;
    const written = languages.find((language) => language.code === locale);
    const isTranslation = written !== undefined && !written.main;
    // Saving an outdated translation asks whether it is up to date now. A draft saves itself while
    // the person types, so there the question waits until they leave.
    const [askUpToDate, setAskUpToDate] = useState(false);
    const [draftSaved, setDraftSaved] = useState(false);

    const form = useZodForm(entryFormSchema, {
        defaultValues:
            loadedEntry === null
                ? emptyEntryFormFor(declared)
                : formValuesFromEntry(loadedEntry, declared),
    });
    const { isDirty } = useFormState({ control: form.control });
    const [title, content, publishedAt] = useWatch({
        control: form.control,
        name: ['title', 'content', 'published_at'],
    });
    const screenTitle = title.trim() === '' ? t('editor.content') : title.trim();
    useDocumentTitle(screenTitle);

    const permissions = useMemo(() => new Set(user.permissions), [user.permissions]);

    // The content library (task 3.3): reusable blocks to insert, page templates to start from.
    const canCreateLibrary = can(user, 'content.create');
    const reusableBlocks = useQuery({
        ...libraryQuery('reusable-blocks'),
        enabled: can(user, 'content.view'),
    });
    const startsEmpty = loadedEntry === null;
    const templates = useQuery({
        ...libraryQuery('page-templates'),
        enabled: can(user, 'content.view') && (startsEmpty || canCreateLibrary),
    });
    const blockLibrary = useMemo(
        () => ({
            reusableBlocks: reusableBlocks.data ?? [],
            saveReusable: canCreateLibrary
                ? async (name: string, blocks: BlockNode[]) => {
                      const item = await createLibraryItem('reusable-blocks', {
                          name,
                          content: blocks,
                      });
                      await queryClient.invalidateQueries({
                          queryKey: libraryKeys.kind('reusable-blocks'),
                      });
                      return item;
                  }
                : undefined,
        }),
        [reusableBlocks.data, canCreateLibrary, queryClient],
    );
    const trashed = entry?.deleted_at !== null && entry?.deleted_at !== undefined;
    const readOnly = trashed || (entry !== null && !entry.abilities.update);
    const canPublish = entry === null ? can(user, 'content.publish') : entry.abilities.publish;
    const plan = publishPlan(entry, publishedAt ?? null, canPublish);
    const words = wordCount(content);

    function setEntry(next: EntryData) {
        entryRef.current = next;
        setEntryState(next);
        queryClient.setQueryData(entryKeys.entry(next.id), next);
    }

    /** After a save: the saved values become the "unchanged" state; later typing stays dirty. */
    function markSaved(sent: EntryFormValues, slug: string) {
        const typedSlug = form.getValues('slug');
        form.reset({ ...sent, slug }, { keepValues: true });
        if (typedSlug === sent.slug && typedSlug !== slug) {
            form.setValue('slug', slug);
        }
    }

    /**
     * Saves the form: creates a new entry, autosaves, or saves for real (`save`). Saves run one
     * at a time, so a slow autosave and a click on "Publish…" never race each other.
     */
    async function persist(mode: 'autosave' | 'save'): Promise<EntryData> {
        while (saving.current !== null) {
            await saving.current.catch(() => undefined);
        }
        const run = (async (): Promise<EntryData> => {
            const sent = form.getValues();
            const current = entryRef.current;
            const input = toEntryInput(sent, current, contentType.templates.length > 0);
            setStatus({ kind: 'saving' });
            try {
                if (current === null) {
                    const created = await createEntry(type, input, newLocale ?? undefined);
                    setEntry(created);
                    markSaved(sent, created.slug);
                    onCreated?.(created);
                    setStatus({ kind: 'saved', at: created.updated_at ?? '', copy: false });
                    await navigate({
                        to: '/entries/$entryId',
                        params: { entryId: String(created.id) },
                        replace: true,
                        ignoreBlocker: true,
                    });
                    return created;
                }
                if (mode === 'autosave') {
                    const result = await autosaveEntry(current.id, input);
                    setEntry(result.entry);
                    const toCopy = result.target === 'copy';
                    if (!toCopy) {
                        setDraftSaved(true);
                        void queryClient.invalidateQueries({
                            queryKey: entryKeys.translations(current.id),
                        });
                    }
                    markSaved(sent, toCopy ? sent.slug : result.entry.slug);
                    if (toCopy) {
                        setCopy({
                            title: input.title,
                            slug: input.slug,
                            excerpt: input.excerpt,
                            content: input.content,
                            fields: input.fields,
                            terms: input.terms,
                            seo: input.seo,
                            saved_at: result.saved_at,
                        });
                    }
                    setStatus({ kind: 'saved', at: result.saved_at, copy: toCopy });
                    return result.entry;
                }
                const saved = await updateEntry(current.id, input);
                setEntry(saved);
                void queryClient.invalidateQueries({ queryKey: entryKeys.translations(saved.id) });
                // Its translations show this entry's status: load them again when opened.
                for (const translation of saved.translations) {
                    queryClient.removeQueries({ queryKey: entryKeys.entry(translation.id) });
                }
                markSaved(sent, saved.slug);
                // A real save replaces the user's autosaved copy (the server deletes it).
                setCopy(null);
                setCopyOffered(false);
                setStatus({ kind: 'saved', at: saved.updated_at ?? '', copy: false });
                return saved;
            } catch (error) {
                setStatus({ kind: 'failed' });
                if (isEditConflict(error)) {
                    setConflict(true);
                } else if (mode === 'save') {
                    applyServerErrors(form as unknown as UseFormReturn<FieldValues>, error);
                }
                throw error;
            }
        })();
        saving.current = run;
        try {
            return await run;
        } finally {
            saving.current = null;
        }
    }

    useAutosave({
        dirty: isDirty,
        // A new entry is created by its first autosave once it has a title.
        enabled: !readOnly && !conflict && (entry !== null || title.trim() !== ''),
        save: () => persist('autosave'),
    });

    function failureText(error: unknown): string {
        return displayDigits(serverMessage(error) ?? t('form.unexpected'), lang);
    }

    async function withBusy(work: () => Promise<void>) {
        setBusy(true);
        try {
            await work();
        } catch (error) {
            if (!isEditConflict(error)) {
                toast.error(failureText(error));
            }
        } finally {
            setBusy(false);
        }
    }

    /**
     * Takes the user to the first field with a problem, in the text or in the side panel. The field
     * shows its own message; `otherwise` is said when no field on the screen does.
     */
    function showFirstError(otherwise: string) {
        const goToFirst = () => {
            const field = document.querySelector<HTMLElement>(
                '[aria-invalid="true"], [data-invalid="true"]',
            );
            field?.scrollIntoView({ block: 'center' });
            field?.focus({ preventScroll: true });
            return field !== null;
        };
        // Once the dialog is closed and the messages are drawn.
        window.setTimeout(() => {
            if (goToFirst()) {
                return;
            }
            // Nothing in the middle of the screen, so the problem is in the panel.
            if (wide) {
                setSidebarOpen(true);
            } else {
                setSheetOpen(true);
            }
            window.setTimeout(() => {
                if (!goToFirst()) {
                    setSheetOpen(false);
                    toast.error(otherwise);
                }
            }, 200);
        }, 200);
    }

    async function confirmPublish() {
        if (!(await form.trigger())) {
            setPublishOpen(false);
            showFirstError(t('form.unexpected'));
            return;
        }
        await withBusy(async () => {
            const saveAndPublish = async () => {
                const saved = await persist('save');
                const at = form.getValues('published_at');
                return plan === 'now'
                    ? await runEntryAction(saved.id, 'publish')
                    : plan === 'schedule' && at !== null
                      ? await scheduleEntry(saved.id, at)
                      : plan === 'submit'
                        ? await runEntryAction(saved.id, 'submit')
                        : saved;
            };
            const result = await saveAndPublish().catch((error: unknown) => {
                // The fields the problem is about are behind the dialog.
                setPublishOpen(false);
                if (applyServerErrors(form as unknown as UseFormReturn<FieldValues>, error)) {
                    showFirstError(failureText(error));
                    return null;
                }
                throw error;
            });
            if (result === null) {
                return;
            }
            setEntry(result);
            form.reset(
                { ...form.getValues(), published_at: result.published_at },
                { keepValues: false },
            );
            setPublishOpen(false);
            toast.success(t(`editor.publish.${plan}.done`));
            setDraftSaved(false);
            if (isTranslation && result.abilities.update) {
                // Asked anew: the save itself may have brought the translation up to date.
                const fresh = await queryClient
                    .fetchQuery({ ...translationsQuery(result.id), staleTime: 0 })
                    .catch(() => null);
                setAskUpToDate(mayBeUpToDate(fresh?.translations, result.id));
            }
        });
    }

    async function unpublish() {
        const current = entryRef.current;
        if (current === null) {
            return;
        }
        await withBusy(async () => {
            const result = await runEntryAction(current.id, 'unpublish');
            setEntry(result);
            form.reset(
                { ...form.getValues(), published_at: result.published_at },
                { keepValues: false },
            );
            toast.success(t('editor.unpublish.done'));
        });
    }

    /** Saves what is unsaved, starts the translation from it, and opens it. */
    async function translate(target: Locale) {
        if (isDirty && !readOnly && !(await form.trigger())) {
            return;
        }
        await withBusy(async () => {
            const current = isDirty && !readOnly ? await persist('autosave') : entryRef.current;
            if (current === null) {
                return;
            }
            const translation = await createTranslation(current.id, target);
            toast.success(t('editor.language.created'));
            await navigate({
                to: '/entries/$entryId',
                params: { entryId: String(translation.id) },
                ignoreBlocker: true,
            });
            // This entry and its other translations now have one more.
            for (const id of [current.id, ...current.translations.map((item) => item.id)]) {
                queryClient.removeQueries({ queryKey: entryKeys.entry(id) });
            }
        });
    }

    // Automatic translation (ADR 0021): the server works in the background and never publishes.
    const overview = useTranslations(entry?.id, languages.length > 0, (state) => {
        void showTranslated(state);
    });

    /** The open entry was just translated: show the new text, or offer it for a published entry. */
    async function showTranslated(state: TranslationStateData) {
        if (state.status === 'failed') {
            return;
        }
        if (state.status === 'ready') {
            const waiting = await queryClient.fetchQuery({
                ...autosaveQuery(state.entry_id),
                staleTime: 0,
            });
            setCopy(waiting);
            setCopyOffered(waiting !== null);
        } else if (!isDirty) {
            await reloadAfterConflict();
        }
        // With typing in between, the next save says that the entry changed.
        toast.success(t('editor.translation.done'));
    }

    async function translateInto(targets: Locale[]) {
        if (isDirty && !readOnly) {
            if (!(await form.trigger())) {
                return;
            }
            // Only saved text is translated, and a published entry is saved by its own button.
            if (entry?.status === 'published' || entry?.status === 'scheduled') {
                toast.error(t('editor.translation.saveFirst'));
                return;
            }
        }
        await withBusy(async () => {
            const current = isDirty && !readOnly ? await persist('autosave') : entryRef.current;
            if (current === null) {
                return;
            }
            const next = await translateAutomatically(current.id, targets);
            queryClient.setQueryData(entryKeys.translations(current.id), next);
            const known = current.translations.map((item) => item.id);
            if (next.translations.some((item) => ![current.id, ...known].includes(item.entry_id))) {
                // A draft was made for a new language: show it, and let the others load it.
                const fresh = await queryClient.fetchQuery({
                    ...entryQuery(current.id),
                    staleTime: 0,
                });
                setEntry({ ...(entryRef.current ?? current), translations: fresh.translations });
                for (const id of known) {
                    queryClient.removeQueries({ queryKey: entryKeys.entry(id) });
                }
            }
            toast.success(t('editor.translation.started'));
        });
    }

    /** Whether it worked; a failure is told in a message. */
    async function markCurrent(): Promise<boolean> {
        const current = entryRef.current;
        let done = false;
        if (current !== null) {
            await withBusy(async () => {
                queryClient.setQueryData(
                    entryKeys.translations(current.id),
                    await markTranslationCurrent(current.id),
                );
                done = true;
            });
        }
        return done;
    }

    async function trash() {
        const current = entryRef.current;
        if (current === null) {
            return;
        }
        await withBusy(async () => {
            await trashEntry(current.id);
            setTrashOpen(false);
            toast.success(t('editor.trash.done'));
            await navigate({ to: list.to, params: list.params as never, ignoreBlocker: true });
        });
    }

    async function preview() {
        // Opened now, while the click still counts, so the browser does not block it.
        const tab = window.open('', '_blank');
        try {
            let current = entryRef.current;
            if (current === null || isDirty) {
                if (!(await form.trigger())) {
                    tab?.close();
                    return;
                }
                current = await persist('autosave');
            }
            const link = await createPreviewLink(current.id);
            if (tab === null) {
                window.open(link.url, '_blank', 'noopener');
            } else {
                tab.opener = null;
                tab.location.href = link.url;
            }
        } catch (error) {
            tab?.close();
            if (!isEditConflict(error)) {
                toast.error(serverMessage(error) ?? t('editor.previewFailed'));
            }
        }
    }

    async function reloadAfterConflict() {
        const current = entryRef.current;
        if (current === null) {
            return;
        }
        const fresh = await queryClient.fetchQuery({ ...entryQuery(current.id), staleTime: 0 });
        setEntry(fresh);
        form.reset(formValuesFromEntry(fresh, declared));
        setConflict(false);
        setStatus({ kind: 'idle' });
    }

    async function restoreCopy() {
        if (copy === null || entry === null) {
            return;
        }
        form.reset(formValuesFromAutosave(copy, entry, declared));
        setCopyOffered(false);
    }

    /** A revision was restored: the server saved it, so it is the entry now and the autosaved copy is gone. */
    function revisionRestored(restored: EntryData) {
        setEntry(restored);
        form.reset(formValuesFromEntry(restored, declared));
        setCopy(null);
        setCopyOffered(false);
        setConflict(false);
        setStatus({ kind: 'saved', at: restored.updated_at ?? '', copy: false });
    }

    async function discardCopy() {
        const current = entryRef.current;
        if (current === null) {
            return;
        }
        await withBusy(async () => {
            await discardAutosave(current.id);
            setCopy(null);
            setCopyOffered(false);
        });
    }

    const statusText = (() => {
        if (status.kind === 'saving') {
            return t('editor.saveStatus.saving');
        }
        if (status.kind === 'failed') {
            return t('editor.saveStatus.failed');
        }
        if (isDirty) {
            return t('editor.saveStatus.unsaved');
        }
        if (status.kind === 'saved') {
            const time = displayDigits(timeOfDay(status.at), lang);
            return status.copy
                ? t('editor.saveStatus.savedCopy', { time })
                : t('editor.saveStatus.saved', { time });
        }
        return '';
    })();

    const languageSection =
        languages.length > 0 && locale !== undefined ? (
            <LanguageSection
                entry={entry}
                languages={languages}
                locale={locale}
                canTranslate={can(user, 'content.create') && !trashed}
                busy={busy || conflict}
                onLocaleChange={setNewLocale}
                onTranslate={(target) => void translate(target)}
                overview={overview}
                canSetUp={can(user, 'settings.update')}
                onAutomatic={(targets) => void translateInto(targets)}
                onMarkCurrent={() => void markCurrent()}
            />
        ) : undefined;

    const SidebarIcon = sidebarOpen ? PanelLeftClose : PanelLeftOpen;
    // "Update" saves a published entry; it is useful while there are changes or a copy.
    const publishDisabled =
        readOnly ||
        busy ||
        conflict ||
        (plan === 'update' && !isDirty && copy === null && entry !== null);

    return (
        <FormProvider {...form}>
            <div className="flex min-h-screen flex-col bg-background">
                <header className="sticky top-0 z-30 flex flex-wrap items-center gap-2 border-b bg-card px-4 py-2.5 text-card-foreground">
                    <Button variant="ghost" asChild>
                        <Link to={list.to} params={list.params as never}>
                            <ArrowRight className="size-4 ltr:rotate-180" aria-hidden="true" />
                            {t('editor.back')}
                        </Link>
                    </Button>
                    <EntryStatusBadge status={entry?.status ?? 'new'} />
                    <span
                        className="text-sm text-muted-foreground"
                        role="status"
                        aria-live="polite"
                    >
                        {statusText}
                    </span>
                    <div className="ms-auto flex items-center gap-1.5">
                        <ThemeToggle />
                        <Button
                            variant="outline"
                            aria-label={t('editor.preview')}
                            onClick={() => void preview()}
                            disabled={conflict}
                        >
                            <Eye className="size-4" aria-hidden="true" />
                            <span className="hidden sm:inline">{t('editor.preview')}</span>
                        </Button>
                        {canCreateLibrary && !readOnly && (content as BlockNode[]).length > 0 && (
                            <Button
                                variant="outline"
                                aria-label={t('library.saveAsTemplate')}
                                onClick={() => setTemplateOpen(true)}
                                disabled={busy}
                            >
                                <LayoutTemplate className="size-4" aria-hidden="true" />
                                <span className="hidden lg:inline">
                                    {t('library.saveAsTemplate')}
                                </span>
                            </Button>
                        )}
                        {entry !== null && !readOnly && (
                            <Button
                                variant="outline"
                                aria-label={t('revisions.open')}
                                onClick={() => setRevisionsOpen(true)}
                                disabled={busy}
                            >
                                <History className="size-4" aria-hidden="true" />
                                <span className="hidden sm:inline">{t('revisions.open')}</span>
                            </Button>
                        )}
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={
                                wide
                                    ? sidebarOpen
                                        ? t('editor.hidePanel')
                                        : t('editor.showPanel')
                                    : t('editor.panel')
                            }
                            aria-expanded={wide ? sidebarOpen : sheetOpen}
                            aria-controls={wide ? 'editor-panel' : undefined}
                            onClick={() =>
                                wide ? setSidebarOpen((open) => !open) : setSheetOpen(true)
                            }
                        >
                            {wide ? (
                                <SidebarIcon
                                    className="size-4 ltr:-scale-x-100"
                                    aria-hidden="true"
                                />
                            ) : (
                                <SlidersHorizontal className="size-4" aria-hidden="true" />
                            )}
                        </Button>
                        <Button onClick={() => setPublishOpen(true)} disabled={publishDisabled}>
                            {t(`editor.publish.${plan}.button`)}
                        </Button>
                    </div>
                </header>

                {conflict && (
                    <div
                        role="alert"
                        className="flex flex-wrap items-center gap-3 border-b bg-warning px-4 py-3 text-sm text-warning-foreground"
                    >
                        <p className="flex-1">{t('editor.conflict.message')}</p>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => void reloadAfterConflict()}
                        >
                            {t('editor.conflict.reload')}
                        </Button>
                    </div>
                )}
                {copyOffered && copy !== null && (
                    <div className="flex flex-wrap items-center gap-3 border-b bg-info px-4 py-3 text-sm text-info-foreground">
                        <p role="status" className="flex-1">
                            {t('editor.autosaveCopy.message', {
                                time:
                                    copy.saved_at === null
                                        ? ''
                                        : displayDigits(timeOfDay(copy.saved_at), lang),
                            })}
                        </p>
                        <Button variant="outline" size="sm" onClick={() => void restoreCopy()}>
                            {t('editor.autosaveCopy.restore')}
                        </Button>
                        <Button variant="ghost" size="sm" onClick={() => void discardCopy()}>
                            {t('editor.autosaveCopy.discard')}
                        </Button>
                    </div>
                )}
                {readOnly && (
                    <p
                        role="status"
                        className="border-b bg-muted px-4 py-3 text-sm text-secondary-foreground"
                    >
                        {trashed ? t('editor.trashedNotice') : t('editor.readOnlyNotice')}
                    </p>
                )}

                <div className="flex flex-1 flex-col md:flex-row">
                    <main className="min-w-0 flex-1 px-4 py-10">
                        {/* The title is a borderless input, so the screen's heading is for screen readers. */}
                        <h1 className="sr-only">{screenTitle}</h1>
                        <fieldset
                            disabled={readOnly}
                            // The writing column follows the entry's language, not the admin's.
                            lang={written?.code}
                            dir={written === undefined ? undefined : written.rtl ? 'rtl' : 'ltr'}
                            className="mx-auto w-full max-w-[720px] space-y-6"
                        >
                            <legend className="sr-only">{t('editor.content')}</legend>
                            <TitleField />
                            {contentType.groups.length > 0 && (
                                <>
                                    <FieldGroups
                                        contentType={contentType}
                                        media={media}
                                        readOnly={readOnly}
                                        locale={locale}
                                    />
                                    <div lang={lang} dir={i18n.dir()} className="pt-2">
                                        <h2 className="text-base font-semibold">
                                            {t('editor.text')}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {t('editor.textHint')}
                                        </p>
                                    </div>
                                </>
                            )}
                            {entry === null &&
                                (content as BlockNode[]).length === 0 &&
                                (templates.data?.length ?? 0) > 0 && (
                                    <TemplateStarter
                                        templates={templates.data ?? []}
                                        onPick={(blocks) =>
                                            form.setValue('content', blocks.map(cloneWithNewIds), {
                                                shouldDirty: true,
                                            })
                                        }
                                    />
                                )}
                            <div className="text-[18px] leading-[1.8]">
                                <BlockDocumentEditor
                                    value={content as BlockNode[]}
                                    onChange={(update) =>
                                        form.setValue(
                                            'content',
                                            update(form.getValues('content') as BlockNode[]),
                                            { shouldDirty: true },
                                        )
                                    }
                                    definitions={definitions}
                                    media={media}
                                    permissions={permissions}
                                    library={blockLibrary}
                                />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {t('editor.stats', {
                                    words: formatNumber(words, lang),
                                    minutes: formatNumber(readingMinutes(words), lang),
                                })}
                            </p>
                            {form.formState.errors.root?.server?.message !== undefined && (
                                <p role="alert" className="text-sm text-destructive">
                                    {form.formState.errors.root.server.message}
                                </p>
                            )}
                        </fieldset>
                    </main>
                    {wide && sidebarOpen && (
                        <aside
                            id="editor-panel"
                            aria-label={t('editor.panel')}
                            className="w-full shrink-0 border-t bg-card md:w-[320px] md:border-t-0 md:border-s"
                        >
                            <EditorSidebar
                                entry={entry}
                                contentType={contentType}
                                taxonomies={taxonomies}
                                canPublish={canPublish}
                                readOnly={readOnly}
                                media={media}
                                locale={locale}
                                language={languageSection}
                                onUnpublish={() => void unpublish()}
                                onTrash={() => setTrashOpen(true)}
                            />
                        </aside>
                    )}
                </div>
            </div>

            <PublishDialog
                open={publishOpen}
                onOpenChange={setPublishOpen}
                plan={plan}
                publishedAt={publishedAt ?? null}
                busy={busy}
                onConfirm={() => void confirmPublish()}
            />
            <SaveReusableDialog
                open={templateOpen}
                onOpenChange={setTemplateOpen}
                title={t('library.saveAsTemplate')}
                description={t('library.saveAsTemplateHint')}
                confirmLabel={t('library.saveAsTemplate')}
                onSave={async (name) => {
                    await createLibraryItem('page-templates', {
                        name,
                        content: form.getValues('content') as BlockNode[],
                    });
                    await queryClient.invalidateQueries({
                        queryKey: libraryKeys.kind('page-templates'),
                    });
                    toast.success(t('library.templateSaved'));
                }}
            />
            {entry !== null && (
                <RevisionsDialog
                    open={revisionsOpen}
                    onOpenChange={setRevisionsOpen}
                    entry={entry}
                    definitions={definitions}
                    unsaved={isDirty}
                    onRestored={revisionRestored}
                />
            )}
            <Dialog open={trashOpen} onOpenChange={setTrashOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('editor.trash.title')}</DialogTitle>
                        <DialogDescription>{t('editor.trash.description')}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setTrashOpen(false)}>
                            {t('editor.cancel')}
                        </Button>
                        <Button variant="destructive" disabled={busy} onClick={() => void trash()}>
                            {t('editor.trash.confirm')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
            {!wide && (
                <DetailsSheet
                    open={sheetOpen}
                    title={t('editor.panel')}
                    onClose={() => setSheetOpen(false)}
                >
                    <div className="sticky top-0 z-10 flex items-center justify-between border-b bg-card px-4 py-2">
                        <h2 className="text-sm font-semibold">{t('editor.panel')}</h2>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={t('common.close')}
                            onClick={() => setSheetOpen(false)}
                        >
                            <X className="size-4" aria-hidden="true" />
                        </Button>
                    </div>
                    <EditorSidebar
                        entry={entry}
                        contentType={contentType}
                        taxonomies={taxonomies}
                        canPublish={canPublish}
                        readOnly={readOnly}
                        media={media}
                        locale={locale}
                        language={languageSection}
                        onUnpublish={() => {
                            setSheetOpen(false);
                            void unpublish();
                        }}
                        onTrash={() => {
                            setSheetOpen(false);
                            setTrashOpen(true);
                        }}
                    />
                </DetailsSheet>
            )}
            <UnsavedChangesGuard when={isDirty && !readOnly} inEditor />
            <UpToDateQuestion
                ask={askUpToDate}
                askOnLeave={
                    draftSaved &&
                    !isDirty &&
                    !readOnly &&
                    isTranslation &&
                    mayBeUpToDate(overview?.translations, entry?.id)
                }
                mainLanguage={languages.find((language) => language.main)?.label ?? ''}
                busy={busy}
                onConfirm={markCurrent}
                onAnswered={() => {
                    setAskUpToDate(false);
                    setDraftSaved(false);
                }}
            />
        </FormProvider>
    );
}

/** The title: a large borderless input at the top of the writing column. */
function TitleField() {
    const { t } = useTranslation();
    return <FormFieldTitle label={t('editor.title')} placeholder={t('editor.titlePlaceholder')} />;
}

function FormFieldTitle({ label, placeholder }: { label: string; placeholder: string }) {
    const { register, formState } = useFormContextTyped();
    const message = formState.errors.title?.message;
    return (
        <div>
            <label htmlFor="entry-title" className="sr-only">
                {label}
            </label>
            <input
                id="entry-title"
                {...register('title')}
                placeholder={placeholder}
                aria-invalid={message !== undefined}
                aria-describedby={message !== undefined ? 'entry-title-error' : undefined}
                className="w-full bg-transparent text-3xl leading-snug font-bold placeholder:text-muted-foreground rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            />
            {message !== undefined && (
                <p id="entry-title-error" role="alert" className="mt-1 text-sm text-destructive">
                    {message}
                </p>
            )}
        </div>
    );
}

function useFormContextTyped() {
    return useFormContext<EntryFormValues>();
}

/**
 * "Start from a template" for a new, empty entry (task 3.3): picking one copies its blocks in.
 * The copy is independent: changing the template later does not change this entry.
 */
function TemplateStarter({
    templates,
    onPick,
}: {
    templates: LibraryItemData[];
    onPick: (blocks: BlockNode[]) => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-wrap items-center gap-3 rounded-lg border bg-card p-3 text-base leading-normal">
            <span className="text-sm font-medium">{t('library.startFrom')}</span>
            <Select
                value=""
                onValueChange={(value) => {
                    const template = templates.find((item) => String(item.id) === value);
                    if (template !== undefined) {
                        onPick(loadBlocks(template.content));
                    }
                }}
            >
                <SelectTrigger className="w-64" aria-label={t('library.startFrom')}>
                    <SelectValue placeholder={t('library.chooseTemplate')} />
                </SelectTrigger>
                <SelectContent>
                    {templates.map((item) => (
                        <SelectItem key={item.id} value={String(item.id)}>
                            {item.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
