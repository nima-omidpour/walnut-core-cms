import { z } from 'zod';
import type {
    FormData as FormDefinition,
    FormFieldData,
    FormFieldType,
    FormFieldWidth,
} from '../../types/generated';
import type { FormInput } from './api';

export const FIELD_TYPES = [
    'text',
    'textarea',
    'email',
    'tel',
    'number',
    'select',
    'radio',
    'checkbox',
    'file',
] as const satisfies readonly FormFieldType[];

export const FIELD_WIDTHS = ['full', 'half', 'third'] as const satisfies readonly FormFieldWidth[];

/** The server's FormFieldData::FILE_EXTENSIONS. */
export const FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];

const MAX_FIELDS = 50;
const MAX_RECIPIENTS = 5;

export function hasOptions(type: FormFieldType): boolean {
    return type === 'select' || type === 'radio';
}

/** One entry per line, blank lines ignored. */
function lines(text: string): string[] {
    return text
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '');
}

const wholeNumber = (max: number, message: string) =>
    z
        .string()
        .refine((value) => value === '' || (/^\d+$/.test(value) && +value >= 1 && +value <= max), {
            message,
        });

/** Validation messages are Persian, like the other admin forms; the server checks it all again. */
const fieldSchema = z
    .object({
        label: z.string().trim().min(1, 'عنوان فیلد را وارد کنید.').max(190),
        name: z
            .string()
            .trim()
            .regex(
                /^[a-z][a-z0-9_]{0,49}$/,
                'فقط حروف کوچک انگلیسی، عدد و _ بنویسید و با یک حرف شروع کنید.',
            ),
        type: z.enum(FIELD_TYPES),
        width: z.enum(FIELD_WIDTHS),
        required: z.boolean(),
        placeholder: z.string().max(190),
        help: z.string().max(500),
        /** One option per line. */
        options: z.string(),
        max_length: wholeNumber(10000, 'عددی از ۱ تا ۱۰۰۰۰ وارد کنید.'),
        extensions: z.array(z.string()),
        max_size_mb: wholeNumber(20, 'عددی از ۱ تا ۲۰ وارد کنید.'),
    })
    .superRefine((field, context) => {
        if (hasOptions(field.type) && lines(field.options).length === 0) {
            context.addIssue({
                code: 'custom',
                path: ['options'],
                message: 'دست‌کم یک گزینه بنویسید.',
            });
        }
    });

export type FieldValues = z.input<typeof fieldSchema>;

const settingsSchema = z.object({
    submit_label: z.string().max(60),
    success_message: z.string().max(1000),
    captcha: z.boolean(),
    notify: z
        .string()
        .refine((value) => lines(value).length <= MAX_RECIPIENTS, 'حداکثر ۵ نشانی ایمیل بنویسید.')
        .refine(
            (value) => lines(value).every((email) => z.email().safeParse(email).success),
            'هر خط باید یک نشانی ایمیل درست باشد.',
        ),
});

const baseSchema = z.object({
    name: z.string().trim().min(1, 'نام فرم را وارد کنید.').max(190),
    settings: settingsSchema,
});

/** A form made in the admin. */
export const customFormSchema = baseSchema.extend({
    fields: z
        .array(fieldSchema)
        .min(1, 'دست‌کم یک فیلد اضافه کنید.')
        .max(MAX_FIELDS)
        .superRefine((fields, context) => {
            const seen = new Set<string>();
            fields.forEach((field, index) => {
                if (seen.has(field.name)) {
                    context.addIssue({
                        code: 'custom',
                        path: [index, 'name'],
                        message: 'این نام تکراری است.',
                    });
                }
                seen.add(field.name);
            });
        }),
});

/** A module's form: its fields are fixed, so they are not part of what is edited. */
export const moduleFormSchema = baseSchema.extend({ fields: z.array(z.any()) });

export type EditorValues = z.input<typeof customFormSchema>;

export function newField(existing: FieldValues[]): FieldValues {
    let number = existing.length + 1;
    while (existing.some((field) => field.name === `field_${number}`)) {
        number++;
    }

    return {
        label: '',
        name: `field_${number}`,
        type: 'text',
        width: 'full',
        required: false,
        placeholder: '',
        help: '',
        options: '',
        max_length: '',
        extensions: ['pdf', 'jpg', 'jpeg', 'png'],
        max_size_mb: '',
    };
}

export function toValues(form: FormDefinition | undefined): EditorValues {
    return {
        name: form?.name ?? '',
        settings: {
            submit_label: form?.settings.submit_label ?? '',
            success_message: form?.settings.success_message ?? '',
            captcha: form?.settings.captcha ?? true,
            notify: form?.settings.notify.join('\n') ?? '',
        },
        fields:
            form === undefined
                ? [newField([])]
                : form.fields.map((field) => ({
                      label: field.label,
                      name: field.name,
                      type: field.type,
                      width: field.width,
                      required: field.required,
                      placeholder: field.placeholder ?? '',
                      help: field.help ?? '',
                      options: field.options.map((option) => option.label).join('\n'),
                      max_length: field.max_length === null ? '' : String(field.max_length),
                      extensions: field.extensions,
                      max_size_mb: field.max_size_mb === null ? '' : String(field.max_size_mb),
                  })),
    };
}

/** An option keeps the value it was saved with while its label stays the same. */
function options(text: string, previous: FormFieldData | undefined) {
    return lines(text).map((label) => ({
        value: previous?.options.find((option) => option.label === label)?.value ?? label,
        label,
    }));
}

export function toInput(values: EditorValues, form: FormDefinition | undefined): FormInput {
    const input: FormInput = {
        name: values.name.trim(),
        settings: {
            submit_label: values.settings.submit_label.trim() || null,
            success_message: values.settings.success_message.trim() || null,
            captcha: values.settings.captcha,
            notify: lines(values.settings.notify),
        },
    };

    if (form?.registered === true) {
        return input;
    }

    return {
        ...input,
        fields: values.fields.map((field) => ({
            name: field.name.trim(),
            type: field.type,
            label: field.label.trim(),
            required: field.required,
            placeholder: field.placeholder.trim() || null,
            help: field.help.trim() || null,
            width: field.width,
            options: hasOptions(field.type)
                ? options(
                      field.options,
                      form?.fields.find((previous) => previous.name === field.name),
                  )
                : [],
            max_length: field.max_length === '' ? null : Number(field.max_length),
            extensions: field.type === 'file' ? field.extensions : [],
            max_size_mb:
                field.type === 'file' && field.max_size_mb !== ''
                    ? Number(field.max_size_mb)
                    : null,
        })),
    };
}
