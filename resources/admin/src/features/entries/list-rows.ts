import { displayDigits, toLatinDigits } from '../../lib/digits';
import type { ContentFieldData } from '../../types/generated';
import { newBlockId } from '../blocks/schema';

/** One row of a list field (ADR 0022): its id, which never changes, and its values by field. */
export type ListRow = { id: string } & Record<string, unknown>;

/** The form's value as rows. A row without an id gets one, so it can be edited and chosen. */
export function toRows(value: unknown): ListRow[] {
    if (!Array.isArray(value)) {
        return [];
    }
    return value
        .filter((row): row is Record<string, unknown> => typeof row === 'object' && row !== null)
        .map((row) =>
            typeof row.id === 'string' ? (row as ListRow) : { ...row, id: newBlockId() },
        );
}

/** What a field of a new row starts with: a required select has no "none", so its first option. */
function startValue(field: ContentFieldData): unknown {
    return field.type === 'select' && field.required ? (field.options?.[0]?.value ?? null) : null;
}

export function newRow(
    fields: readonly ContentFieldData[],
    values: Record<string, unknown> = {},
): ListRow {
    return {
        ...Object.fromEntries(fields.map((field) => [field.name, startValue(field)])),
        ...values,
        id: newBlockId(),
    };
}

/** The name of a row: its first text field, or else its place in the list. */
export function rowName(
    fields: readonly ContentFieldData[],
    row: ListRow,
    index: number,
    lang: string,
): string {
    const name = fields.find((field) => field.type === 'text')?.name;
    const text = name === undefined ? undefined : row[name];
    return typeof text === 'string' && text.trim() !== ''
        ? text.trim()
        : displayDigits(index + 1, lang);
}

export type ManyRows = {
    from: number;
    to: number;
    perGroup: number;
    /** `group`: 201, 202, 301...; `running`: 1, 2, 3... after the highest number there is. */
    scheme: 'group' | 'running';
    /** The values every new row gets. */
    values: Record<string, unknown>;
};

/** How many rows would be asked for, before numbers already in use are left out. */
export function countMany({ from, to, perGroup }: ManyRows): number {
    return to < from ? 0 : (to - from + 1) * perGroup;
}

/** The rows to add for a range of groups. Numbers the list already has are skipped. */
export function makeMany(
    field: ContentFieldData,
    rows: readonly ListRow[],
    many: ManyRows,
    lang: string,
): ListRow[] {
    const { fields, numbering } = field;
    if (fields === null || numbering === null) {
        return [];
    }

    const used = new Set(
        rows.map((row) => row[numbering.number]).map((value) => plainNumber(value)),
    );
    let running = Math.max(0, ...[...used].filter((text) => /^\d{1,9}$/.test(text)).map(Number));

    const added: ListRow[] = [];
    for (let group = many.from; group <= many.to; group++) {
        for (let place = 1; place <= many.perGroup; place++) {
            running++;
            const number =
                many.scheme === 'running'
                    ? String(running)
                    : `${group}${String(place).padStart(2, '0')}`;
            if (!used.has(number)) {
                used.add(number);
                added.push(
                    newRow(fields, {
                        ...many.values,
                        [numbering.group]: group,
                        [numbering.number]: displayDigits(number, lang),
                    }),
                );
            }
        }
    }
    return added;
}

function plainNumber(value: unknown): string {
    return typeof value === 'string' || typeof value === 'number'
        ? toLatinDigits(String(value)).trim()
        : '';
}
