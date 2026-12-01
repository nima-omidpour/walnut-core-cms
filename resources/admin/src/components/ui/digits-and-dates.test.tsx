// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import i18n, { setLanguage } from '../../i18n';
import { DirectionProvider } from '../direction-provider';
import { JalaliDatePicker } from './jalali-date-picker';
import { NumberInput, normalizeNumberText } from './number-input';

beforeAll(() => {
    process.env.TZ = 'America/Los_Angeles';
});

afterEach(async () => {
    cleanup();
    await i18n.changeLanguage('fa');
    window.localStorage.clear();
});

function Numbers({
    decimal = false,
    onLatest,
}: {
    decimal?: boolean;
    onLatest?: (v: string) => void;
}) {
    const [value, setValue] = useState('');
    return (
        <NumberInput
            aria-label="تعداد"
            value={value}
            allowDecimal={decimal}
            onValueChange={(next) => {
                setValue(next);
                onLatest?.(next);
            }}
        />
    );
}

describe('NumberInput', () => {
    it.each([
        ['۱۲۳', '123'],
        ['١٢٣', '123'],
        ['123', '123'],
        ['۱2٣', '123'],
        ['a1b2', '12'],
        ['1.5', '15'],
    ])('turns typed "%s" into "%s"', async (typed, expected) => {
        let latest = '';
        render(<Numbers onLatest={(v) => (latest = v)} />);

        await userEvent.type(screen.getByRole('textbox', { name: 'تعداد' }), typed);

        expect(latest).toBe(expected);
    });

    it('allows one decimal point when asked', async () => {
        let latest = '';
        render(<Numbers decimal onLatest={(v) => (latest = v)} />);

        await userEvent.type(screen.getByRole('textbox', { name: 'تعداد' }), '۱٫۵.۲');

        expect(latest).toBe('1.52');
    });

    it('shows Persian digits in the Persian UI, whatever was typed', async () => {
        render(<Numbers />);
        const input = screen.getByRole<HTMLInputElement>('textbox', { name: 'تعداد' });

        await userEvent.type(input, '1405');

        expect(input.value).toBe('۱۴۰۵');
    });

    it('shows Latin digits in the English UI', async () => {
        await setLanguage('en');
        render(<Numbers />);
        const input = screen.getByRole<HTMLInputElement>('textbox', { name: 'تعداد' });

        await userEvent.type(input, '۱۴۰۵');

        expect(input.value).toBe('1405');
    });

    it('normalises text on its own', () => {
        expect(normalizeNumberText('۱٬۲۳۴')).toBe('1234');
        expect(normalizeNumberText('۱.۲.۳', true)).toBe('1.23');
    });
});

describe('JalaliDatePicker', () => {
    function setup(value: string | null) {
        const onChange = vi.fn();
        render(
            <DirectionProvider lang={i18n.language}>
                <JalaliDatePicker value={value} onChange={onChange} aria-label="تاریخ انتشار" />
            </DirectionProvider>,
        );
        return {
            onChange,
            input: screen.getByRole<HTMLInputElement>('textbox', { name: 'تاریخ انتشار' }),
        };
    }

    it('shows the stored UTC date as a Jalali date with Persian digits', () => {
        // 20:30 UTC is already the next day in Tehran.
        const { input } = setup('2025-03-20T20:30:00.000Z');

        expect(input.value).toBe('۱۴۰۴/۰۱/۰۱');
    });

    it('shows Latin digits in the English UI', async () => {
        await setLanguage('en');
        const { input } = setup('2025-03-20T20:30:00.000Z');

        expect(input.value).toBe('1404/01/01');
    });

    it('is empty without a value', () => {
        expect(setup(null).input.value).toBe('');
    });

    it.each(['۱۴۰۴/۰۱/۰۱', '1404/01/01', '١٤٠٤/١/١'])(
        'emits the UTC start of the day for typed "%s"',
        async (typed) => {
            const { onChange, input } = setup(null);

            await userEvent.type(input, typed);
            await userEvent.tab();

            expect(onChange).toHaveBeenCalledExactlyOnceWith('2025-03-20T20:30:00.000Z');
        },
    );

    it('commits on Enter too', async () => {
        const { onChange, input } = setup(null);

        await userEvent.type(input, '1404/12/29{Enter}');

        expect(onChange).toHaveBeenCalledExactlyOnceWith('2026-03-19T20:30:00.000Z');
    });

    it('keeps the time of day when another day is typed', async () => {
        // 13:30 in Tehran.
        const { onChange, input } = setup('2025-03-21T10:00:00.000Z');

        await userEvent.clear(input);
        await userEvent.type(input, '1404/01/05');
        await userEvent.tab();

        expect(onChange).toHaveBeenLastCalledWith('2025-03-25T10:00:00.000Z');
    });

    it.each(['1404/13/01', '1404/12/30', 'abc', '1404/01'])(
        'ignores the invalid date "%s" and shows the last good value again',
        async (typed) => {
            const { onChange, input } = setup('2025-03-20T20:30:00.000Z');

            await userEvent.clear(input);
            await userEvent.type(input, typed);
            await userEvent.tab();

            expect(onChange).not.toHaveBeenCalled();
            expect(input.value).toBe('۱۴۰۴/۰۱/۰۱');
        },
    );

    it('emits null when the text is cleared', async () => {
        const { onChange, input } = setup('2025-03-20T20:30:00.000Z');

        await userEvent.clear(input);
        await userEvent.tab();

        expect(onChange).toHaveBeenCalledExactlyOnceWith(null);
    });

    it('picks a day from the calendar and emits the right UTC time', async () => {
        const { onChange } = setup('2025-03-21T10:00:00.000Z');

        await userEvent.click(screen.getByRole('button', { name: 'باز کردن تقویم' }));
        expect(await screen.findByText('فروردین ۱۴۰۴')).toBeTruthy();
        await userEvent.click(screen.getByRole('button', { name: '۵ فروردین ۱۴۰۴' }));

        // 5 Farvardin 1404 at the same 13:30 Tehran time.
        expect(onChange).toHaveBeenCalledExactlyOnceWith('2025-03-25T10:00:00.000Z');
    });

    it('marks the selected day', async () => {
        setup('2025-03-21T10:00:00.000Z');

        await userEvent.click(screen.getByRole('button', { name: 'باز کردن تقویم' }));

        expect(
            screen.getByRole('button', { name: '۱ فروردین ۱۴۰۴' }).getAttribute('aria-pressed'),
        ).toBe('true');
        expect(
            screen.getByRole('button', { name: '۲ فروردین ۱۴۰۴' }).getAttribute('aria-pressed'),
        ).toBe('false');
    });

    it('moves between months and shows Esfand with the right number of days', async () => {
        setup('2025-03-21T10:00:00.000Z');
        await userEvent.click(screen.getByRole('button', { name: 'باز کردن تقویم' }));

        await userEvent.click(screen.getByRole('button', { name: 'ماه قبل' }));

        expect(await screen.findByText('اسفند ۱۴۰۳')).toBeTruthy();
        expect(screen.getByRole('button', { name: '۳۰ اسفند ۱۴۰۳' })).toBeTruthy();

        await userEvent.click(screen.getByRole('button', { name: 'ماه بعد' }));
        await userEvent.click(screen.getByRole('button', { name: 'ماه بعد' }));

        expect(await screen.findByText('اردیبهشت ۱۴۰۴')).toBeTruthy();
    });

    it('has no day 30 in Esfand of a common year', async () => {
        setup('2026-03-10T10:00:00.000Z');
        await userEvent.click(screen.getByRole('button', { name: 'باز کردن تقویم' }));

        expect(await screen.findByText('اسفند ۱۴۰۴')).toBeTruthy();
        expect(screen.getByRole('button', { name: '۲۹ اسفند ۱۴۰۴' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: '۳۰ اسفند ۱۴۰۴' })).toBeNull();
    });

    it('can clear the date with the clear button', async () => {
        const { onChange } = setup('2025-03-21T10:00:00.000Z');

        await userEvent.click(screen.getByRole('button', { name: 'پاک کردن تاریخ' }));

        expect(onChange).toHaveBeenCalledExactlyOnceWith(null);
    });
});
