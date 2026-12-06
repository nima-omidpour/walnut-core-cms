import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { autoDir } from '../../lib/utils';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import type { BlockFieldData } from '../../types/generated';
import { FieldMessage } from './FieldMessage';
import type { BlockEditProps } from './registry';
import { RichTextInput } from './RichTextInput';
import type { FieldError, RichText } from './types';

const CONTROL =
    'w-full rounded-md border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/**
 * The form for a block that has no editor of its own (a module's block declared only in PHP):
 * one control per field, labelled with the server's field labels (ADR 0007).
 */
export function GenericBlockEdit({ block, definition, onChange, errors }: BlockEditProps) {
    return (
        <div className="space-y-3">
            {definition.fields.map((field) => (
                <GenericField
                    key={field.name}
                    field={field}
                    value={block.attrs[field.name]}
                    error={errors[field.name]}
                    onChange={(value) => onChange({ [field.name]: value })}
                />
            ))}
        </div>
    );
}

function GenericField({
    field,
    value,
    error,
    onChange,
}: {
    field: BlockFieldData;
    value: unknown;
    error: FieldError | undefined;
    onChange: (value: unknown) => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const errorId = `${id}-error`;
    const describedBy = error === undefined ? undefined : errorId;

    if (field.type === 'boolean') {
        return (
            <div className="space-y-1">
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={value === true}
                        onChange={(event) => onChange(event.target.checked)}
                    />
                    {field.label}
                </label>
                <FieldMessage id={errorId} error={error} />
            </div>
        );
    }

    let control;
    switch (field.type) {
        case 'rich_text':
            control = (
                <RichTextInput
                    value={Array.isArray(value) ? (value as RichText) : []}
                    onChange={onChange}
                    marks={field.marks ?? []}
                    label={field.label}
                    invalid={error !== undefined}
                    describedBy={describedBy}
                />
            );
            break;
        case 'text':
            control = (
                <textarea
                    id={id}
                    dir={autoDir(value)}
                    rows={3}
                    className={CONTROL}
                    value={typeof value === 'string' ? value : ''}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) => onChange(event.target.value)}
                />
            );
            break;
        case 'enum':
            control = (
                <select
                    id={id}
                    className={CONTROL}
                    value={String(value)}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) =>
                        onChange(
                            (field.options ?? []).find(
                                (option) => String(option) === event.target.value,
                            ),
                        )
                    }
                >
                    {(field.options ?? []).map((option) => (
                        <option key={option} value={String(option)}>
                            {option}
                        </option>
                    ))}
                </select>
            );
            break;
        case 'integer':
            control = (
                <Input
                    id={id}
                    inputMode="numeric"
                    dir="ltr"
                    value={typeof value === 'number' ? String(value) : ''}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) => {
                        const text = event.target.value.trim();
                        onChange(text === '' ? null : Number(text));
                    }}
                />
            );
            break;
        case 'list':
            control = (
                <p className="text-sm text-muted-foreground">{t('blocks.listNotEditable')}</p>
            );
            break;
        default:
            control = (
                <Input
                    id={id}
                    dir={field.type === 'url' ? 'ltr' : 'auto'}
                    value={typeof value === 'string' ? value : ''}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) => onChange(event.target.value)}
                />
            );
    }

    return (
        <div className="space-y-1">
            {field.type !== 'rich_text' && field.type !== 'list' && (
                <label htmlFor={id} className="text-sm text-muted-foreground">
                    {field.label}
                </label>
            )}
            {control}
            <FieldMessage id={errorId} error={error} />
        </div>
    );
}
