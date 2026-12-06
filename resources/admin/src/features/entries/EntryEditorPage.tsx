import { useQuery } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { isAxiosError } from 'axios';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { can, useCurrentUser } from '../auth/current-user';
import { editorType, useContentTypes, type EntryType } from '../content-types/api';
import { blockTypesQuery } from '../blocks/api';
import { useMediaPicker } from '../media/MediaPicker';
import { autosaveQuery, entryQuery, taxonomiesQuery } from './api';
import { EntryEditor } from './EntryEditor';

/**
 * The editor route: `/entries/new?type=post` (or any registered type) writes a new entry,
 * `/entries/{id}` edits one.
 * When a new entry is first saved the URL changes to its id, and the editor stays as it is.
 */
export function EntryEditorPage({ entryId, type }: { entryId: string; type?: EntryType }) {
    const { t } = useTranslation();
    const user = useCurrentUser();
    const [created, setCreated] = useState<number | null>(null);
    const picker = useMediaPicker();
    const contentTypes = useContentTypes();

    const id = entryId === 'new' ? null : Number(entryId);
    const validId = id === null || (Number.isInteger(id) && id > 0);
    const newSession = id === null || id === created;
    const loadEntry = validId && !newSession && id !== null;

    const blockTypes = useQuery(blockTypesQuery);
    const taxonomies = useQuery(taxonomiesQuery);
    const entry = useQuery({ ...entryQuery(id ?? 0), enabled: loadEntry });
    const autosave = useQuery({
        ...autosaveQuery(id ?? 0),
        enabled: loadEntry && entry.data?.abilities.update === true,
    });

    const failure = [blockTypes.error, taxonomies.error, entry.error].find((e) => e !== null);
    if (
        !validId ||
        failure !== undefined ||
        (newSession && id === null && !can(user, 'content.create'))
    ) {
        const status = isAxiosError(failure) ? failure.response?.status : undefined;
        const message =
            status === 404 || !validId
                ? t('editor.notFound')
                : status === 403 || failure === undefined
                  ? t('common.forbidden')
                  : t('editor.loadFailed');
        return (
            <div className="mx-auto max-w-xl space-y-4 p-10 text-center">
                <p role="alert">{message}</p>
                <Link to="/" className="text-sm text-highlight-foreground underline">
                    {t('editor.back')}
                </Link>
            </div>
        );
    }

    const autosaveReady = !loadEntry || entry.data?.abilities.update !== true || autosave.isFetched;
    if (
        user === undefined ||
        blockTypes.data === undefined ||
        taxonomies.data === undefined ||
        (loadEntry && entry.data === undefined) ||
        !autosaveReady
    ) {
        return (
            <p className="p-10 text-center text-muted-foreground" role="status">
                {t('editor.loading')}
            </p>
        );
    }

    return (
        <>
            <EntryEditor
                key={newSession ? 'new' : entryId}
                entry={newSession ? null : (entry.data ?? null)}
                type={type ?? 'post'}
                contentType={editorType(contentTypes, entry.data?.type ?? type ?? 'post')}
                autosave={newSession ? null : (autosave.data ?? null)}
                definitions={blockTypes.data}
                taxonomies={taxonomies.data}
                user={user}
                media={picker.source}
                onCreated={(saved) => setCreated(saved.id)}
            />
            {picker.dialog}
        </>
    );
}

export default EntryEditorPage;
