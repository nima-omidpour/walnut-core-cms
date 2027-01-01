import { Trash2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { Controller, useFormContext, useWatch } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { FormField } from '../../components/form/FormField';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { JalaliDatePicker } from '../../components/ui/jalali-date-picker';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { displayDigits, formatNumber } from '../../lib/digits';
import { atTimeOfDay, formatDate, timeOfDay } from '../../lib/jalali';
import { isHttpUrl } from '../../lib/safe-url';
import { siteName } from '../../lib/site';
import type {
    ContentTypeData,
    EntryData,
    Locale,
    TaxonomyData,
    TaxonomyTermData,
} from '../../types/generated';
import type { MediaSource } from '../blocks/context';
import { allowsTaxonomy, type EntryType } from '../content-types/api';
import { CustomField, ImageIdField } from './CustomField';
import { EntryStatusBadge } from './EntryStatusBadge';
import { NONE, textareaClass } from './field-control';
import { DEFAULT_ROBOTS, ROBOTS, type EntryFormValues } from './form';
import { ListField } from './ListField';
import { publicPath } from './public-path';

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="space-y-3 border-b px-5 py-4 last:border-b-0">
            <h2 className="text-sm font-semibold">{title}</h2>
            {children}
        </section>
    );
}

/**
 * The editor's side panel (docs/05): publish (status and the Jalali date and time in Tehran),
 * URL slug with the full address, the content type's own fields that are in no group (ADR 0023)
 * and its template (task 3.2), the taxonomies the type uses, featured image, search engines and sharing (Google preview and SEO
 * fields), and "move to trash". Every field is bound to the editor form.
 */
export function EditorSidebar({
    entry,
    contentType,
    taxonomies,
    canPublish,
    readOnly,
    media,
    locale,
    language,
    onUnpublish,
    onTrash,
}: {
    entry: EntryData | null;
    contentType: ContentTypeData;
    taxonomies: TaxonomyData[];
    canPublish: boolean;
    readOnly: boolean;
    media: MediaSource | null;
    /** The entry's language, for its address; undefined until known. */
    locale?: Locale;
    /** The language and translations section, on a site with several languages. */
    language?: ReactNode;
    onUnpublish: () => void;
    onTrash: () => void;
}) {
    const { t } = useTranslation();
    const status = entry?.status ?? 'new';
    const dateEditable = canPublish && !readOnly && status !== 'published';
    const type = contentType.name;
    const grouped = new Set(contentType.groups.flatMap((group) => group.fields));
    const own = contentType.fields.filter((field) => !grouped.has(field.name));
    const lists = own.filter((field) => field.type === 'list');
    const details = own.filter((field) => field.type !== 'list');

    return (
        <div className="divide-y-0">
            <Section title={t('editor.sidebar.publish')}>
                <div className="flex items-center justify-between gap-2 text-sm">
                    <span className="text-muted-foreground">{t('editor.sidebar.status')}</span>
                    <EntryStatusBadge status={status} />
                </div>
                <PublishDateField editable={dateEditable} />
                {entry !== null &&
                    canPublish &&
                    !readOnly &&
                    (status === 'published' || status === 'scheduled' || status === 'pending') && (
                        <Button variant="outline" className="w-full" onClick={onUnpublish}>
                            {t(`editor.unpublish.${status}`)}
                        </Button>
                    )}
            </Section>

            {language !== undefined && (
                <Section title={t('editor.language.title')}>{language}</Section>
            )}

            <Section title={t('editor.sidebar.url')}>
                <SlugField type={type} locale={locale} readOnly={readOnly} />
            </Section>

            {/* A list is a part of its own ("Rooms"), above the single values. */}
            {lists.map((field) => (
                <Section key={field.name} title={field.label}>
                    <ListField
                        field={field}
                        fields={contentType.fields}
                        media={media}
                        readOnly={readOnly}
                    />
                </Section>
            ))}

            {details.length > 0 && (
                <Section title={t('editor.sidebar.details')}>
                    {details.map((field) => (
                        <CustomField
                            key={field.name}
                            field={field}
                            fields={contentType.fields}
                            media={media}
                            readOnly={readOnly}
                            type={contentType.name}
                            locale={locale}
                        />
                    ))}
                </Section>
            )}

            {contentType.templates.length > 0 && (
                <Section title={t('editor.sidebar.template')}>
                    <TemplateField templates={contentType.templates} readOnly={readOnly} />
                </Section>
            )}

            {taxonomies
                .filter((taxonomy) => allowsTaxonomy(contentType, taxonomy.key))
                .map((taxonomy) => (
                    <Section key={taxonomy.id} title={taxonomyLabel(taxonomy, t)}>
                        <TermPicker taxonomy={taxonomy} readOnly={readOnly} />
                    </Section>
                ))}

            {contentType.featured_image && (
                <Section title={t('editor.sidebar.featuredImage')}>
                    <ImageIdField
                        name="featured_image"
                        media={media}
                        readOnly={readOnly}
                        chooseLabel={t('editor.sidebar.chooseImage')}
                        removeLabel={t('editor.sidebar.removeImage')}
                    />
                </Section>
            )}

            <Section title={t('editor.sidebar.search')}>
                <SeoPanel
                    type={type}
                    locale={locale}
                    showExcerpt={contentType.excerpt}
                    media={media}
                    readOnly={readOnly}
                />
            </Section>

            {entry !== null && entry.abilities.delete && entry.deleted_at === null && (
                <div className="px-5 py-4">
                    <Button
                        variant="ghost"
                        className="w-full text-destructive hover:text-destructive"
                        onClick={onTrash}
                    >
                        <Trash2 className="size-4" aria-hidden="true" />
                        {t('editor.trash.action')}
                    </Button>
                </div>
            )}
        </div>
    );
}

function taxonomyLabel(taxonomy: TaxonomyData, t: (key: string) => string): string {
    if (taxonomy.key === 'category') {
        return t('editor.sidebar.categories');
    }
    if (taxonomy.key === 'tag') {
        return t('editor.sidebar.tags');
    }
    return taxonomy.name;
}

/** The publish date: a Jalali date and an `HH:mm` time, both in Tehran; the value is UTC. */
function PublishDateField({ editable }: { editable: boolean }) {
    const { t, i18n } = useTranslation();
    const { control } = useFormContext<EntryFormValues>();
    const [timeDraft, setTimeDraft] = useState<string | null>(null);

    return (
        <Controller
            control={control}
            name="published_at"
            render={({ field }) => {
                const value = field.value ?? null;
                if (!editable) {
                    return (
                        <p className="text-sm">
                            <span className="text-muted-foreground">
                                {t('editor.sidebar.publishDate')}:{' '}
                            </span>
                            {value === null
                                ? t('editor.sidebar.immediately')
                                : formatDate(value, i18n.language, { withTime: true })}
                        </p>
                    );
                }
                const commitTime = (text: string) => {
                    setTimeDraft(null);
                    if (value === null) {
                        return;
                    }
                    const next = atTimeOfDay(new Date(value), text);
                    if (next !== null) {
                        field.onChange(next.toISOString());
                    }
                };

                return (
                    <div className="space-y-2">
                        <span className="block text-sm font-medium" id="publish-date-label">
                            {t('editor.sidebar.publishDate')}
                        </span>
                        <JalaliDatePicker
                            aria-label={t('editor.sidebar.publishDay')}
                            value={value}
                            onChange={(next) => field.onChange(next)}
                        />
                        <Input
                            aria-label={t('editor.sidebar.publishTime')}
                            dir="ltr"
                            className="text-start"
                            inputMode="numeric"
                            placeholder={displayDigits('09:00', i18n.language)}
                            disabled={value === null}
                            value={
                                timeDraft ??
                                (value === null
                                    ? ''
                                    : displayDigits(timeOfDay(value), i18n.language))
                            }
                            onChange={(event) => setTimeDraft(event.target.value)}
                            onBlur={(event) => commitTime(event.target.value)}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter') {
                                    event.preventDefault();
                                    commitTime(event.currentTarget.value);
                                }
                            }}
                        />
                        <p className="text-xs text-muted-foreground">
                            {t('editor.sidebar.publishDateHint')}
                        </p>
                    </div>
                );
            }}
        />
    );
}

function SlugField({
    type,
    locale,
    readOnly,
}: {
    type: EntryType;
    locale: Locale | undefined;
    readOnly: boolean;
}) {
    const { t } = useTranslation();
    const slug = useWatch<EntryFormValues, 'slug'>({ name: 'slug' });
    const address = `${window.location.origin}${publicPath(type, slug.trim() === '' ? '…' : slug.trim(), locale)}`;

    return (
        <>
            <FormField
                name="slug"
                label={t('editor.sidebar.slug')}
                description={t('editor.sidebar.slugHint')}
            >
                {({ value, ...field }) => (
                    <Input
                        {...field}
                        dir="auto"
                        disabled={readOnly}
                        value={typeof value === 'string' ? value : ''}
                    />
                )}
            </FormField>
            <p className="text-xs break-all text-muted-foreground" dir="ltr">
                {address}
            </p>
        </>
    );
}

function TermPicker({ taxonomy, readOnly }: { taxonomy: TaxonomyData; readOnly: boolean }) {
    const { t } = useTranslation();
    const { control } = useFormContext<EntryFormValues>();

    if (taxonomy.terms.length === 0) {
        return <p className="text-sm text-muted-foreground">{t('editor.sidebar.noTerms')}</p>;
    }

    // Categories nest; a term whose parent is not in the list shows at the top level.
    const ids = new Set(taxonomy.terms.map((term) => term.id));
    const children = new Map<number | null, TaxonomyTermData[]>();
    for (const term of taxonomy.terms) {
        const parent =
            taxonomy.hierarchical && term.parent_id !== null && ids.has(term.parent_id)
                ? term.parent_id
                : null;
        children.set(parent, [...(children.get(parent) ?? []), term]);
    }

    return (
        <Controller
            control={control}
            name="terms"
            render={({ field }) => {
                const selected = new Set(field.value);
                const toggle = (id: number, on: boolean) => {
                    const next = new Set(selected);
                    if (on) {
                        next.add(id);
                    } else {
                        next.delete(id);
                    }
                    field.onChange([...next]);
                };
                const branch = (parent: number | null, depth: number): ReactNode =>
                    (children.get(parent) ?? []).map((term) => (
                        <li key={term.id}>
                            <label
                                className="flex min-h-9 items-center gap-2 text-sm"
                                style={{ paddingInlineStart: `${depth * 1.25}rem` }}
                            >
                                <Checkbox
                                    checked={selected.has(term.id)}
                                    disabled={readOnly}
                                    onChange={(event) => toggle(term.id, event.target.checked)}
                                />
                                {term.name}
                            </label>
                            {children.has(term.id) && <ul>{branch(term.id, depth + 1)}</ul>}
                        </li>
                    ));

                return (
                    <ul className="max-h-56 overflow-y-auto" aria-label={taxonomy.name}>
                        {branch(null, 0)}
                    </ul>
                );
            }}
        />
    );
}

/** The theme template, from the ones the content type offers; "default" stores none. */
function TemplateField({
    templates,
    readOnly,
}: {
    templates: ContentTypeData['templates'];
    readOnly: boolean;
}) {
    const { t } = useTranslation();
    return (
        <FormField name="template" label={t('editor.sidebar.templateLabel')}>
            {({ value, onChange, onBlur, name, id, ...aria }) => (
                <Select
                    name={name}
                    disabled={readOnly}
                    value={typeof value === 'string' && value !== '' ? value : NONE}
                    onValueChange={(next) => onChange(next === NONE ? '' : next)}
                >
                    <SelectTrigger
                        id={id}
                        onBlur={onBlur}
                        aria-invalid={aria['aria-invalid']}
                        aria-describedby={aria['aria-describedby']}
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={NONE}>{t('editor.sidebar.defaultTemplate')}</SelectItem>
                        {templates.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </FormField>
    );
}

/** Google cuts titles and descriptions longer than about this (characters, a rough guide). */
const TITLE_LIMIT = 60;
const DESCRIPTION_LIMIT = 160;

/**
 * Search engines and sharing (docs/05, task 1.16): a Google-style preview of the result, then
 * the summary, SEO title, description, canonical address, robots and the sharing image. The
 * preview shows what the public page prints (App\Core\Seo\Actions\BuildSeoPage): an SEO title is
 * the whole title, otherwise `Title | Site name`; the SEO description, else the summary.
 */
function SeoPanel({
    type,
    locale,
    showExcerpt,
    media,
    readOnly,
}: {
    type: EntryType;
    locale: Locale | undefined;
    /** Whether the content type has a summary (task 3.2). */
    showExcerpt: boolean;
    media: MediaSource | null;
    readOnly: boolean;
}) {
    const { t, i18n } = useTranslation();
    const [title, slug, excerpt, seo] = useWatch<
        EntryFormValues,
        ['title', 'slug', 'excerpt', 'seo']
    >({
        name: ['title', 'slug', 'excerpt', 'seo'],
    });
    const site = siteName();

    const ownTitle = seo.title.trim();
    const shownTitle =
        ownTitle !== ''
            ? ownTitle
            : `${title.trim() === '' ? t('editor.titlePlaceholder') : title.trim()}${site === '' ? '' : ` | ${site}`}`;
    const shownDescription = seo.description.trim() !== '' ? seo.description : excerpt;
    const canonical = seo.canonical.trim();
    const address =
        canonical !== '' && isHttpUrl(canonical)
            ? canonical.replace(/^https?:\/\//i, '')
            : `${window.location.host}${publicPath(type, slug.trim() === '' ? '…' : slug.trim(), locale)}`;
    const noindex = seo.robots.startsWith('noindex');

    const counter = (length: number, limit: number) =>
        t(length > limit ? 'editor.seo.tooLong' : 'editor.seo.length', {
            count: length,
            shown: formatNumber(length, i18n.language),
            limit: formatNumber(limit, i18n.language),
        });

    const robotsOptions = [DEFAULT_ROBOTS, ...ROBOTS];

    return (
        <>
            <div className="space-y-1 rounded-lg border bg-card p-3" aria-hidden="true">
                <p className="truncate text-xs text-muted-foreground" dir="ltr">
                    {address}
                </p>
                <p className="line-clamp-1 text-base text-highlight-foreground">{shownTitle}</p>
                <p className="line-clamp-2 text-xs text-secondary-foreground">
                    {shownDescription.trim() === ''
                        ? t('editor.sidebar.noDescription')
                        : shownDescription}
                </p>
            </div>
            {noindex && (
                <p
                    role="note"
                    className="rounded-md bg-warning p-2 text-xs text-warning-foreground"
                >
                    {t('editor.seo.noindexNote')}
                </p>
            )}
            {showExcerpt && (
                <FormField
                    name="excerpt"
                    label={t('editor.sidebar.excerpt')}
                    description={t('editor.sidebar.excerptHint', {
                        shown: formatNumber(excerpt.length, i18n.language),
                    })}
                >
                    {({ value, ...field }) => (
                        <textarea
                            {...field}
                            rows={3}
                            disabled={readOnly}
                            className={textareaClass}
                            value={typeof value === 'string' ? value : ''}
                        />
                    )}
                </FormField>
            )}
            <FormField
                name="seo.title"
                label={t('editor.seo.title')}
                description={`${t('editor.seo.titleHint')} ${counter(ownTitle.length, TITLE_LIMIT)}`}
            >
                {({ value, ...field }) => (
                    <Input
                        {...field}
                        dir="auto"
                        disabled={readOnly}
                        placeholder={shownTitle}
                        value={typeof value === 'string' ? value : ''}
                    />
                )}
            </FormField>
            <FormField
                name="seo.description"
                label={t('editor.seo.description')}
                description={`${t('editor.seo.descriptionHint')} ${counter(seo.description.trim().length, DESCRIPTION_LIMIT)}`}
            >
                {({ value, ...field }) => (
                    <textarea
                        {...field}
                        rows={3}
                        disabled={readOnly}
                        className={textareaClass}
                        value={typeof value === 'string' ? value : ''}
                    />
                )}
            </FormField>
            <FormField
                name="seo.canonical"
                label={t('editor.seo.canonical')}
                description={t('editor.seo.canonicalHint')}
            >
                {({ value, ...field }) => (
                    <Input
                        {...field}
                        dir="ltr"
                        inputMode="url"
                        disabled={readOnly}
                        placeholder="https://"
                        value={typeof value === 'string' ? value : ''}
                    />
                )}
            </FormField>
            <FormField name="seo.robots" label={t('editor.seo.robots')}>
                {({ value, onChange, onBlur, name, id, ...aria }) => (
                    <Select
                        name={name}
                        disabled={readOnly}
                        value={typeof value === 'string' ? value : DEFAULT_ROBOTS}
                        onValueChange={onChange}
                    >
                        <SelectTrigger id={id} onBlur={onBlur} {...aria}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {robotsOptions.map((option) => (
                                <SelectItem key={option} value={option}>
                                    {t(`terms.robots.${option.replace(',', '_')}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </FormField>
            <div className="space-y-2">
                <span className="block text-sm font-medium">{t('editor.seo.image')}</span>
                <ImageIdField
                    name="seo.og_image_id"
                    media={media}
                    readOnly={readOnly}
                    chooseLabel={t('editor.seo.chooseImage')}
                    removeLabel={t('editor.seo.removeImage')}
                />
                <p className="text-xs text-muted-foreground">{t('editor.seo.imageHint')}</p>
            </div>
        </>
    );
}
