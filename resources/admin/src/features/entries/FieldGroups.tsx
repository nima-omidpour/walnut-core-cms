import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { cn } from '../../lib/utils';
import type {
    ContentFieldData,
    ContentFieldGroupData,
    ContentTypeData,
} from '../../types/generated';
import type { MediaSource } from '../blocks/context';
import { CustomField } from './CustomField';
import { ListField } from './ListField';

/** A text field that may hold more than this takes the whole row. */
const LONG_TEXT = 150;

function isWide(field: ContentFieldData): boolean {
    return (
        field.type === 'textarea' ||
        (field.type === 'text' && field.max !== null && field.max > LONG_TEXT)
    );
}

type FieldGroupsProps = {
    contentType: ContentTypeData;
    media: MediaSource | null;
    readOnly: boolean;
    /** The entry's language. */
    locale: string | undefined;
};

/**
 * The content type's grouped fields (ADR 0023): a section for each group in the middle of the
 * editor, two fields to a row. They are part of the form around the text, so they follow the
 * admin's language and direction, not the entry's.
 */
export function FieldGroups({ contentType, media, readOnly, locale }: FieldGroupsProps) {
    const { i18n } = useTranslation();

    return (
        <div lang={i18n.language} dir={i18n.dir()} className="space-y-6">
            {contentType.groups.map((group) => (
                <Group
                    key={group.fields.join()}
                    group={group}
                    contentType={contentType}
                    media={media}
                    readOnly={readOnly}
                    locale={locale}
                />
            ))}
        </div>
    );
}

function Group({
    group,
    contentType,
    media,
    readOnly,
    locale,
}: FieldGroupsProps & { group: ContentFieldGroupData }) {
    const id = useId();
    const fields = group.fields.flatMap(
        (name) => contentType.fields.find((field) => field.name === name) ?? [],
    );

    return (
        <section aria-labelledby={id} className="rounded-xl border bg-card p-4 sm:p-5">
            <h2 id={id} className="mb-4 text-base font-semibold">
                {group.label}
            </h2>
            <div className="grid items-start gap-x-4 gap-y-5 sm:grid-cols-2">
                {fields.map((field) => (
                    <div
                        key={field.name}
                        className={cn('min-w-0', isWide(field) && 'sm:col-span-2')}
                    >
                        {field.type === 'list' ? (
                            <div className="space-y-2">
                                <h3 className="text-sm font-medium">{field.label}</h3>
                                <ListField
                                    field={field}
                                    fields={contentType.fields}
                                    media={media}
                                    readOnly={readOnly}
                                />
                            </div>
                        ) : (
                            <CustomField
                                field={field}
                                fields={contentType.fields}
                                media={media}
                                readOnly={readOnly}
                                type={contentType.name}
                                locale={locale}
                            />
                        )}
                    </div>
                ))}
            </div>
        </section>
    );
}
