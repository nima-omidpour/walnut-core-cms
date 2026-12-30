import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useRef } from 'react';
import type { TranslationStateData } from '../../types/generated';
import { entryKeys, translationsQuery } from './api';

const POLL_MS = 4000;

export function isTranslating(state: TranslationStateData | undefined): boolean {
    return state?.status === 'queued' || state?.status === 'running';
}

/**
 * Whether this translation is marked as outdated and a person can say it no longer is: not while
 * it is being translated, nor while a new automatic text waits to be checked.
 */
export function mayBeUpToDate(
    translations: TranslationStateData[] | undefined,
    entryId: number | undefined,
): boolean {
    const state = translations?.find((item) => item.entry_id === entryId);
    return state?.outdated === true && !isTranslating(state) && state.status !== 'ready';
}

/**
 * How the entry's translations stand (ADR 0021), asked again every few seconds while one is being
 * translated. `onFinished` runs when the open entry itself was the one translated.
 */
export function useTranslations(
    entryId: number | undefined,
    enabled: boolean,
    onFinished: (state: TranslationStateData) => void,
) {
    const queryClient = useQueryClient();
    const { data } = useQuery({
        ...translationsQuery(entryId ?? 0),
        enabled: enabled && entryId !== undefined,
        refetchInterval: (query) =>
            query.state.data?.translations.some(isTranslating) === true ? POLL_MS : false,
    });

    const busy = useRef(new Set<number>());
    const finished = useRef(onFinished);
    useEffect(() => {
        finished.current = onFinished;
    });
    useEffect(() => {
        for (const state of data?.translations ?? []) {
            if (isTranslating(state)) {
                busy.current.add(state.entry_id);
            } else if (busy.current.delete(state.entry_id)) {
                if (state.entry_id === entryId) {
                    finished.current(state);
                } else {
                    // Its editor loads the translated text when it is opened next.
                    queryClient.removeQueries({ queryKey: entryKeys.entry(state.entry_id) });
                }
            }
        }
    }, [data, entryId, queryClient]);

    return data;
}
