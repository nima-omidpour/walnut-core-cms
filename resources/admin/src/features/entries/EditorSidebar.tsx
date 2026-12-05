import { ImageIcon, Trash2, X } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { Controller, useFormContext, useWatch } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { FormField } from '../../components/form/FormField';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { JalaliDatePicker } from '../../components/ui/jalali-date-picker';
import { displayDigits, formatNumber } from '../../lib/digits';
import { atTimeOfDay, formatDate, timeOfDay } from '../../lib/jalali';
import type { EntryData, EntryType, TaxonomyData, TaxonomyTermData } from '../../types/generated';
import type { MediaSource } from '../blocks/context';
import { EntryStatusBadge } from './EntryStatusBadge';
import type { EntryFormValues } from './form';

/** The public path of an entry. Task 1.15 sets the URL patterns of pages and posts. */
export function publicPath(_type: EntryType, slug: string): string {
    return `/${slug}`;
}

const textareaClass =
    'w-full rounded-lg border border-input bg-card px-3 py-2 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive';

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
 * URL slug with the full address, categories and tags, featured image, the search result
 * preview, and "move to trash". Every field is bound to the editor form.
 */
export function EditorSidebar({
    entry,
    type,
    taxonomies,
    canPublish,
    readOnly,
    media,
    onUnpublish,
    onTrash,
}: {
    entry: EntryData | null;
    type: EntryType;
    taxonomies: TaxonomyData[];
    canPublish: boolean;
    readOnly: boolean;
    media: MediaSource | null;
    onUnpublish: () => void;
    onTrash: () => void;
}) {
    const { t } = useTranslation();
    const status = entry?.status ?? 'new';
    const dateEditable = canPublish && !readOnly && status !== 'published';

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

            <Section title={t('editor.sidebar.url')}>
                <SlugField type={type} readOnly={readOnly} />
            </Section>

            {taxonomies.map((taxonomy) => (
                <Section key={taxonomy.id} title={taxonomyLabel(taxonomy, t)}>
                    <TermPicker taxonomy={taxonomy} readOnly={readOnly} />
                </Section>
            ))}

            <Section title={t('editor.sidebar.featuredImage')}>
                <FeaturedImageField media={media} readOnly={readOnly} />
            </Section>

            <Section title={t('editor.sidebar.search')}>
                <SearchPreview type={type} readOnly={readOnly} />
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

function SlugField({ type, readOnly }: { type: EntryType; readOnly: boolean }) {
    const { t } = useTranslation();
    const slug = useWatch<EntryFormValues, 'slug'>({ name: 'slug' });
    const address = `${window.location.origin}${publicPath(type, slug.trim() === '' ? '…' : slug.trim())}`;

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

/**
 * The featured image, kept as a media id in the entry's `fields.featured_image`. Choosing one
 * needs the media library (task 1.12); until then the button says it is not available.
 */
function FeaturedImageField({ media, readOnly }: { media: MediaSource | null; readOnly: boolean }) {
    const { t, i18n } = useTranslation();
    const { control } = useFormContext<EntryFormValues>();

    return (
        <Controller
            control={control}
            name="featured_image"
            render={({ field }) => {
                const id = field.value ?? null;
                const thumbnail = id === null ? null : (media?.thumbnail?.(id) ?? null);
                const choose = async () => {
                    if (media === null) {
                        return;
                    }
                    const [item] = await media.pick({ multiple: false });
                    if (item !== undefined) {
                        field.onChange(item.id);
                    }
                };

                if (id !== null) {
                    return (
                        <div className="flex items-center gap-3">
                            {thumbnail !== null ? (
                                <img
                                    src={thumbnail}
                                    alt=""
                                    className="size-16 rounded-md border object-cover"
                                />
                            ) : (
                                <span className="flex size-16 items-center justify-center rounded-md border bg-muted text-xs text-muted-foreground">
                                    {displayDigits(`#${id}`, i18n.language)}
                                </span>
                            )}
                            {!readOnly && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('editor.sidebar.removeImage')}
                                    onClick={() => field.onChange(null)}
                                >
                                    <X className="size-4" aria-hidden="true" />
                                </Button>
                            )}
                        </div>
                    );
                }

                return (
                    <div className="space-y-2">
                        <Button
                            variant="outline"
                            className="w-full"
                            disabled={media === null || readOnly}
                            onClick={() => void choose()}
                        >
                            <ImageIcon className="size-4" aria-hidden="true" />
                            {t('editor.sidebar.chooseImage')}
                        </Button>
                        {media === null && (
                            <p className="text-xs text-muted-foreground">
                                {t('blocks.media.unavailable')}
                            </p>
                        )}
                    </div>
                );
            }}
        />
    );
}

/**
 * How the entry may look in search results: title, address and description (the excerpt).
 * Task 1.16 adds the SEO title, description and robots fields on top.
 */
function SearchPreview({ type, readOnly }: { type: EntryType; readOnly: boolean }) {
    const { t, i18n } = useTranslation();
    const [title, slug, excerpt] = useWatch<EntryFormValues, ['title', 'slug', 'excerpt']>({
        name: ['title', 'slug', 'excerpt'],
    });

    return (
        <>
            <div className="space-y-1 rounded-lg border bg-card p-3" aria-hidden="true">
                <p className="truncate text-xs text-muted-foreground" dir="ltr">
                    {window.location.host}
                    {publicPath(type, slug.trim() === '' ? '…' : slug.trim())}
                </p>
                <p className="line-clamp-1 text-base text-highlight-foreground">
                    {title.trim() === '' ? t('editor.titlePlaceholder') : title}
                </p>
                <p className="line-clamp-2 text-xs text-secondary-foreground">
                    {excerpt.trim() === '' ? t('editor.sidebar.noDescription') : excerpt}
                </p>
            </div>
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
        </>
    );
}
