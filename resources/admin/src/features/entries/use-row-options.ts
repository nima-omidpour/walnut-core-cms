import { useMemo } from 'react';
import { useWatch } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import type { ContentFieldData, ContentOptionData } from '../../types/generated';
import type { EntryFormValues } from './form';
import { rowName, toRows } from './list-rows';

/** The rows a reference field can choose, by the name of the list they are in. */
export type RowOptions = Record<string, ContentOptionData[]>;

/** The rows that the reference fields among `columns` can choose. */
export function useRowOptions(
    columns: readonly ContentFieldData[],
    fields: readonly ContentFieldData[],
): RowOptions {
    const { i18n } = useTranslation();
    const values = useWatch<EntryFormValues, 'fields'>({ name: 'fields' });
    const lang = i18n.language;

    // Built anew only when a list changes, so the rows of a long table are not all drawn again.
    const key = JSON.stringify(
        columns
            .filter((column) => column.of !== null)
            .map((column) => {
                const list = fields.find((field) => field.name === column.of);
                return [
                    column.of,
                    toRows(values[column.of ?? '']).map((row, index) => ({
                        value: row.id,
                        label: rowName(list?.fields ?? [], row, index, lang),
                    })),
                ];
            }),
    );
    return useMemo(
        () => Object.fromEntries(JSON.parse(key) as [string, ContentOptionData[]][]),
        [key],
    );
}
