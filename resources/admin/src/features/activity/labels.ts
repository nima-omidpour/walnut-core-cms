import type { TFunction } from 'i18next';
import { formatBytes } from '../../lib/bytes';
import { displayDigits } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import type { ActivityChangeData, ActivityData, ContentTypeData } from '../../types/generated';
import { permissionLabel, roleLabel } from '../roles/labels';

/** Fields whose value is a number: digits follow the UI language. */
const NUMBERS = new Set([
    'level',
    'position',
    'status_code',
    'items',
    'count',
    'author_id',
    'parent_id',
    'taxonomy_id',
    'folder_id',
    'front_page_id',
    'posts_per_page',
    'retention_days',
]);

/** The log joins lists with this (ActivityData::display). */
const LIST_SEPARATOR = ', ';

export type ActivityWords = { t: TFunction; lang: string; types: ContentTypeData[] };

/** What the change happened to: settings groups are stored by key, everything else by its name. */
export function subjectLabel(row: ActivityData, { t }: ActivityWords): string {
    if (row.subject === null) {
        return t('activity.none');
    }
    if (row.module !== 'settings') {
        return row.subject;
    }
    return row.subject === 'appearance'
        ? t('permissions.modules.appearance')
        : t(`settings.sections.${row.subject}.title`, { defaultValue: row.subject });
}

export function fieldLabel(row: ActivityData, field: string, { t }: ActivityWords): string {
    if (field.startsWith('block:')) {
        return t('activity.fields.block');
    }
    if (row.module === 'settings') {
        return t([`settings.fields.${row.subject}.${field}`, `activity.fields.${field}`], {
            defaultValue: field,
        });
    }
    switch (field) {
        case 'settings.notify':
            return t('forms.editor.notify');
        case 'settings.captcha':
            return t('forms.editor.captcha');
        case 'settings.submit_label':
            return t('forms.editor.submitLabel');
        case 'settings.success_message':
            return t('forms.editor.successMessage');
        default:
            return t(`activity.fields.${field}`, { defaultValue: field });
    }
}

/**
 * A stored value in the words of the UI: the log holds what the database held ("draft", "ar",
 * "2026-12-26T18:17:18+00:00"). A value nothing is known about is shown as it is.
 */
export function valueLabel(
    row: ActivityData,
    field: string,
    value: ActivityChangeData['before'],
    { t, lang, types }: ActivityWords,
): string {
    if (value === null || value === '') {
        return t('activity.none');
    }
    if (field === 'status' && row.module === 'content') {
        return t(`entries.status.${value}`, { defaultValue: value });
    }
    if (field === 'type' && row.module === 'content') {
        return types.find((type) => type.name === value)?.singular_label ?? value;
    }
    if (field === 'locale') {
        return languageName(value, lang);
    }
    if (field.endsWith('_at')) {
        return Number.isNaN(Date.parse(value))
            ? value
            : formatDate(value, lang, { withTime: true });
    }
    if (field === 'roles' || field === 'permissions') {
        const label = field === 'roles' ? roleLabel : permissionLabel;
        return value
            .split(LIST_SEPARATOR)
            .map((name) => label(name, t))
            .join(lang === 'fa' ? '، ' : LIST_SEPARATOR);
    }
    if (row.module === 'system' && field === 'size') {
        return formatBytes(Number(value), lang);
    }
    if (row.module === 'system' && field === 'offsite') {
        return value === 'none'
            ? t('activity.none')
            : t(`backups.status.${value}`, { defaultValue: value });
    }
    if (value === 'true' || value === 'false') {
        return value === 'true' ? t('activity.yes') : t('activity.no');
    }
    return NUMBERS.has(field) ? displayDigits(value, lang) : value;
}

/**
 * Keeps a value's own direction to itself (Unicode isolates), so two English values around the
 * arrow of a Persian line stay in the order they are read: before, then after.
 */
export function isolate(value: string): string {
    return `\u2068${value}\u2069`;
}

/** "عربی" for `ar`. The browser knows the names of languages. */
function languageName(code: string, lang: string): string {
    try {
        return new Intl.DisplayNames([lang], { type: 'language' }).of(code) ?? code;
    } catch {
        return code;
    }
}
