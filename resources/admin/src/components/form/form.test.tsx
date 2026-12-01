// @vitest-environment jsdom
import { cleanup, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { AxiosError, type AxiosResponse } from 'axios';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { z } from 'zod';
import { Form, SubmitButton } from './Form';
import { CheckboxField, InputField, NumberField, SelectField } from './FormField';
import { resolveFieldName } from './server-errors';
import { useZodForm } from './use-zod-form';

afterEach(cleanup);

const schema = z.object({
    name: z.string().min(1, 'نام الزامی است'),
    email: z.string().email('ایمیل معتبر نیست'),
    role: z.string().min(1, 'نقش را انتخاب کنید'),
    age: z.string().regex(/^\d+$/, 'سن باید عدد باشد'),
    active: z.boolean(),
});
type Values = z.output<typeof schema>;

const valid: Values = {
    name: 'علی',
    email: 'ali@example.test',
    role: 'editor',
    age: '30',
    active: true,
};

function Example({
    onSubmit,
    defaults = {},
}: {
    onSubmit: (values: Values) => void | Promise<void>;
    defaults?: Partial<Values>;
}) {
    const form = useZodForm(schema, {
        defaultValues: { name: '', email: '', role: '', age: '', active: false, ...defaults },
    });
    return (
        <Form form={form} onSubmit={onSubmit}>
            <InputField name="name" label="نام" required />
            <InputField
                name="email"
                label="ایمیل"
                type="email"
                description="برای ورود استفاده می‌شود"
            />
            <SelectField
                name="role"
                label="نقش"
                placeholder="انتخاب کنید"
                options={[
                    { value: 'editor', label: 'ویراستار' },
                    { value: 'author', label: 'نویسنده' },
                ]}
            />
            <NumberField name="age" label="سن" />
            <CheckboxField name="active" label="فعال" />
            <SubmitButton>ذخیره</SubmitButton>
        </Form>
    );
}

function apiError(status: number, data: unknown) {
    return new AxiosError('failed', 'ERR_BAD_REQUEST', undefined, {}, {
        status,
        data,
    } as AxiosResponse);
}

const submit = () => userEvent.click(screen.getByRole('button', { name: 'ذخیره' }));

describe('Form: Zod validation', () => {
    it('shows each field error and does not submit', async () => {
        const onSubmit = vi.fn();
        render(<Example onSubmit={onSubmit} />);

        await submit();

        expect(await screen.findByText('نام الزامی است')).toBeTruthy();
        expect(screen.getByText('ایمیل معتبر نیست')).toBeTruthy();
        expect(screen.getByText('نقش را انتخاب کنید')).toBeTruthy();
        expect(screen.getByText('سن باید عدد باشد')).toBeTruthy();
        expect(onSubmit).not.toHaveBeenCalled();
    });

    it('ties the label, the control and the error together for assistive technology', async () => {
        render(<Example onSubmit={vi.fn()} />);
        await submit();

        const name = screen.getByLabelText(/نام/);
        const error = await screen.findByText('نام الزامی است');
        expect(name.getAttribute('aria-invalid')).toBe('true');
        expect(name.getAttribute('aria-describedby')).toContain(error.id);
        expect(error.getAttribute('role')).toBe('alert');
    });

    it('links the description, and marks required fields', async () => {
        render(<Example onSubmit={vi.fn()} />);

        const email = screen.getByLabelText('ایمیل');
        const description = screen.getByText('برای ورود استفاده می‌شود');
        expect(email.getAttribute('aria-describedby')).toBe(description.id);
        expect(email.getAttribute('aria-invalid')).toBe('false');
        expect(screen.getByText('*').getAttribute('aria-hidden')).toBe('true');
    });

    it('focuses the first invalid field', async () => {
        render(<Example onSubmit={vi.fn()} />);

        await submit();

        await waitFor(() => expect(document.activeElement).toBe(screen.getByLabelText(/نام/)));
    });

    it('submits the values once everything is valid', async () => {
        const onSubmit = vi.fn();
        render(<Example onSubmit={onSubmit} />);

        await userEvent.type(screen.getByLabelText(/نام/), 'علی');
        await userEvent.type(screen.getByLabelText('ایمیل'), 'ali@example.test');
        await userEvent.click(screen.getByRole('combobox', { name: 'نقش' }));
        await userEvent.click(await screen.findByRole('option', { name: 'ویراستار' }));
        await userEvent.type(screen.getByLabelText('سن'), '۳۰');
        await userEvent.click(screen.getByRole('checkbox', { name: 'فعال' }));
        await submit();

        await waitFor(() => expect(onSubmit).toHaveBeenCalledTimes(1));
        // Persian digits typed, Latin digits sent.
        expect(onSubmit.mock.calls[0]?.[0]).toEqual(valid);
    });

    it('clears an error once the field is fixed', async () => {
        render(<Example onSubmit={vi.fn()} />);
        await submit();
        await screen.findByText('نام الزامی است');

        await userEvent.type(screen.getByLabelText(/نام/), 'علی');

        await waitFor(() => expect(screen.queryByText('نام الزامی است')).toBeNull());
    });
});

describe('Form: server errors', () => {
    it('puts 422 errors on the matching fields and focuses the first', async () => {
        const onSubmit = vi.fn().mockRejectedValue(
            apiError(422, {
                message: 'The given data was invalid.',
                code: 'validation_failed',
                errors: {
                    email: ['این ایمیل قبلاً ثبت شده است.', 'دومی'],
                    name: ['نام تکراری است.'],
                },
            }),
        );
        render(<Example onSubmit={onSubmit} defaults={valid} />);

        await submit();

        expect(await screen.findByText('این ایمیل قبلاً ثبت شده است.')).toBeTruthy();
        expect(screen.getByText('نام تکراری است.')).toBeTruthy();
        expect(screen.queryByText('دومی')).toBeNull();
        expect(screen.getByLabelText('ایمیل').getAttribute('aria-invalid')).toBe('true');
        // Object key order: email came first.
        await waitFor(() => expect(document.activeElement).toBe(screen.getByLabelText('ایمیل')));
    });

    it('lets the person fix a server error by editing the field', async () => {
        const onSubmit = vi.fn().mockRejectedValueOnce(
            apiError(422, {
                code: 'validation_failed',
                errors: { email: ['این ایمیل قبلاً ثبت شده است.'] },
            }),
        );
        render(<Example onSubmit={onSubmit} defaults={valid} />);
        await submit();
        await screen.findByText('این ایمیل قبلاً ثبت شده است.');

        await userEvent.type(screen.getByLabelText('ایمیل'), 'x');

        await waitFor(() => expect(screen.queryByText('این ایمیل قبلاً ثبت شده است.')).toBeNull());
    });

    it('shows errors for fields the form does not have as a form-level message', async () => {
        const onSubmit = vi.fn().mockRejectedValue(
            apiError(422, {
                code: 'validation_failed',
                errors: { unknown_field: ['مقدار نامعتبر است.'] },
            }),
        );
        render(<Example onSubmit={onSubmit} defaults={valid} />);

        await submit();

        expect((await screen.findByRole('alert')).textContent).toBe('مقدار نامعتبر است.');
    });

    it('shows the server message for other failures', async () => {
        const onSubmit = vi.fn().mockRejectedValue(
            apiError(409, {
                code: 'edit_conflict',
                message: 'کس دیگری این را تغییر داده است.',
            }),
        );
        render(<Example onSubmit={onSubmit} defaults={valid} />);

        await submit();

        expect((await screen.findByRole('alert')).textContent).toBe(
            'کس دیگری این را تغییر داده است.',
        );
    });

    it('shows a general message when the failure has none', async () => {
        const onSubmit = vi.fn().mockRejectedValue(new Error('network down'));
        render(<Example onSubmit={onSubmit} defaults={valid} />);

        await submit();

        expect((await screen.findByRole('alert')).textContent).toBe(
            'ذخیره انجام نشد. دوباره تلاش کنید.',
        );
    });

    it('removes the form-level message on the next try', async () => {
        const onSubmit = vi
            .fn()
            .mockRejectedValueOnce(new Error('boom'))
            .mockResolvedValueOnce(undefined);
        render(<Example onSubmit={onSubmit} defaults={valid} />);
        await submit();
        await screen.findByRole('alert');

        await submit();

        await waitFor(() => expect(screen.queryByRole('alert')).toBeNull());
        expect(onSubmit).toHaveBeenCalledTimes(2);
    });

    it('finds the field a Laravel error name belongs to', () => {
        const values = { name: '', roles: ['a'], address: { city: '' } };

        expect(resolveFieldName('name', values)).toBe('name');
        expect(resolveFieldName('roles.0', values)).toBe('roles');
        expect(resolveFieldName('roles.3', values)).toBe('roles');
        expect(resolveFieldName('address.city', values)).toBe('address.city');
        expect(resolveFieldName('address.zip', values)).toBe('address');
        expect(resolveFieldName('other', values)).toBeNull();
    });
});

describe('Form: submitting', () => {
    it('disables the submit button while saving and ignores a second click', async () => {
        let finish!: () => void;
        const onSubmit = vi.fn(() => new Promise<void>((resolve) => (finish = resolve)));
        render(<Example onSubmit={onSubmit} defaults={valid} />);
        const button = screen.getByRole('button', { name: 'ذخیره' }) as HTMLButtonElement;
        expect(button.disabled).toBe(false);

        await userEvent.click(button);

        await waitFor(() => expect(button.disabled).toBe(true));
        expect(button.getAttribute('aria-busy')).toBe('true');
        await userEvent.click(button);
        expect(onSubmit).toHaveBeenCalledTimes(1);

        finish();

        await waitFor(() => expect(button.disabled).toBe(false));
        expect(button.getAttribute('aria-busy')).toBe('false');
    });

    it('enables the button again after a failed save', async () => {
        const onSubmit = vi.fn().mockRejectedValue(new Error('boom'));
        render(<Example onSubmit={onSubmit} defaults={valid} />);
        const button = screen.getByRole('button', { name: 'ذخیره' }) as HTMLButtonElement;

        await userEvent.click(button);

        await screen.findByRole('alert');
        expect(button.disabled).toBe(false);
    });

    it('can be disabled from outside', () => {
        function Disabled() {
            const form = useZodForm(z.object({ a: z.string() }), { defaultValues: { a: '' } });
            return (
                <Form form={form} onSubmit={vi.fn()}>
                    <SubmitButton disabled>ذخیره</SubmitButton>
                </Form>
            );
        }
        render(<Disabled />);

        expect((screen.getByRole('button', { name: 'ذخیره' }) as HTMLButtonElement).disabled).toBe(
            true,
        );
    });
});
