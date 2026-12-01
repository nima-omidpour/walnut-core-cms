// @vitest-environment jsdom
import { act, cleanup, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState, type ReactNode } from 'react';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { DirectionProvider, directionFor, useDirection } from '../direction-provider';
import { THEME_STORAGE_KEY, ThemeProvider } from '../theme-provider';
import { ThemeToggle } from '../theme-toggle';
import { Button } from './button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from './dialog';
import { Input } from './input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from './select';
import { Toaster, toast } from './toaster';

afterEach(() => {
    cleanup();
    document.documentElement.removeAttribute('dir');
    document.documentElement.removeAttribute('lang');
    document.documentElement.classList.remove('dark');
    window.localStorage.clear();
});

const directions = [
    { lang: 'fa', dir: 'rtl' },
    { lang: 'en', dir: 'ltr' },
] as const;

function Shell({ lang, children }: { lang: string; children: ReactNode }) {
    return (
        <ThemeProvider>
            <DirectionProvider lang={lang}>{children}</DirectionProvider>
        </ThemeProvider>
    );
}

describe('DirectionProvider', () => {
    it.each(directions)('sets dir=$dir and lang=$lang on <html> for $lang', ({ lang, dir }) => {
        render(
            <Shell lang={lang}>
                <p>x</p>
            </Shell>,
        );

        expect(document.documentElement.dir).toBe(dir);
        expect(document.documentElement.lang).toBe(lang);
    });

    it('maps languages to directions', () => {
        expect(directionFor('fa')).toBe('rtl');
        expect(directionFor('ar')).toBe('rtl');
        expect(directionFor('en')).toBe('ltr');
    });

    it('exposes the direction to components', () => {
        function Probe() {
            return <span>{useDirection().dir}</span>;
        }
        render(
            <Shell lang="fa">
                <Probe />
            </Shell>,
        );

        expect(screen.getByText('rtl')).toBeTruthy();
    });
});

describe.each(directions)('base components in $dir ($lang)', ({ lang, dir }) => {
    it('renders Button, handles clicks and never submits a form by accident', async () => {
        let clicks = 0;
        let submits = 0;
        render(
            <Shell lang={lang}>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        submits += 1;
                    }}
                >
                    <Button onClick={() => (clicks += 1)}>ذخیره</Button>
                </form>
            </Shell>,
        );

        await userEvent.click(screen.getByRole('button', { name: 'ذخیره' }));

        expect(clicks).toBe(1);
        expect(submits).toBe(0);
        expect(document.documentElement.dir).toBe(dir);
    });

    it('renders a disabled Button that cannot be clicked', async () => {
        let clicks = 0;
        render(
            <Shell lang={lang}>
                <Button disabled onClick={() => (clicks += 1)}>
                    ذخیره
                </Button>
            </Shell>,
        );

        await userEvent.click(screen.getByRole('button', { name: 'ذخیره' }));

        expect(clicks).toBe(0);
    });

    it('renders Input and accepts typing', async () => {
        render(
            <Shell lang={lang}>
                <Input aria-label="نام" />
            </Shell>,
        );

        const input = screen.getByRole<HTMLInputElement>('textbox', { name: 'نام' });
        await userEvent.type(input, 'نیما');

        expect(input.value).toBe('نیما');
    });

    it('renders Select, opens it and picks an option', async () => {
        function Example() {
            const [value, setValue] = useState('');
            return (
                <Select value={value} onValueChange={setValue}>
                    <SelectTrigger aria-label="نقش">
                        <SelectValue placeholder="انتخاب کنید" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="editor">ویراستار</SelectItem>
                        <SelectItem value="author">نویسنده</SelectItem>
                    </SelectContent>
                </Select>
            );
        }
        render(
            <Shell lang={lang}>
                <Example />
            </Shell>,
        );

        const trigger = screen.getByRole('combobox', { name: 'نقش' });
        await userEvent.click(trigger);
        const list = await screen.findByRole('listbox');
        expect(list.closest('[dir]')?.getAttribute('dir')).toBe(dir);
        await userEvent.click(screen.getByRole('option', { name: 'نویسنده' }));

        await waitFor(() => expect(trigger.textContent).toContain('نویسنده'));
    });

    it('renders Dialog with its title and description', async () => {
        render(
            <Shell lang={lang}>
                <Dialog>
                    <DialogTrigger asChild>
                        <Button>باز کن</Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>حذف کاربر</DialogTitle>
                        <DialogDescription>این کار قابل بازگشت نیست.</DialogDescription>
                    </DialogContent>
                </Dialog>
            </Shell>,
        );

        await userEvent.click(screen.getByRole('button', { name: 'باز کن' }));

        const dialog = await screen.findByRole('dialog', { name: 'حذف کاربر' });
        expect(dialog.getAttribute('aria-describedby')).toBeTruthy();
    });

    it('shows a toast', async () => {
        render(
            <Shell lang={lang}>
                <Toaster />
            </Shell>,
        );

        act(() => {
            toast('ذخیره شد');
        });

        expect(await screen.findByText('ذخیره شد')).toBeTruthy();
        expect(document.querySelector('[data-sonner-toaster]')?.getAttribute('dir')).toBe(dir);
    });
});

describe('Dialog focus and keyboard', () => {
    function Example() {
        return (
            <Shell lang="fa">
                <Button>بیرون از پنجره</Button>
                <Dialog>
                    <DialogTrigger asChild>
                        <Button>باز کن</Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>ویرایش</DialogTitle>
                        <DialogDescription>توضیح</DialogDescription>
                        <Input aria-label="عنوان" />
                        <Button>تایید</Button>
                    </DialogContent>
                </Dialog>
            </Shell>
        );
    }

    it('moves focus inside and keeps Tab from leaving it', async () => {
        render(<Example />);
        const outside = screen.getByRole('button', { name: 'بیرون از پنجره' });

        await userEvent.click(screen.getByRole('button', { name: 'باز کن' }));
        const dialog = await screen.findByRole('dialog');
        await waitFor(() => expect(dialog.contains(document.activeElement)).toBe(true));

        for (let press = 0; press < 6; press += 1) {
            await userEvent.tab();
            expect(dialog.contains(document.activeElement)).toBe(true);
            expect(document.activeElement).not.toBe(outside);
        }
        for (let press = 0; press < 6; press += 1) {
            await userEvent.tab({ shift: true });
            expect(dialog.contains(document.activeElement)).toBe(true);
        }
    });

    it('closes on Esc and returns focus to the trigger', async () => {
        render(<Example />);
        const trigger = screen.getByRole('button', { name: 'باز کن' });

        await userEvent.click(trigger);
        await screen.findByRole('dialog');
        await userEvent.keyboard('{Escape}');

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(document.activeElement).toBe(trigger);
    });

    it('closes with the close button, which has an accessible name', async () => {
        render(<Example />);

        await userEvent.click(screen.getByRole('button', { name: 'باز کن' }));
        await screen.findByRole('dialog');
        await userEvent.click(screen.getByRole('button', { name: 'بستن' }));

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
    });
});

describe('theme', () => {
    beforeEach(() => window.localStorage.clear());

    it('toggles light and dark, updates <html> and remembers the choice', async () => {
        window.localStorage.setItem(THEME_STORAGE_KEY, 'light');
        render(
            <Shell lang="fa">
                <ThemeToggle />
            </Shell>,
        );
        expect(document.documentElement.classList.contains('dark')).toBe(false);

        await userEvent.click(screen.getByRole('button', { name: 'تم تیره' }));

        expect(document.documentElement.classList.contains('dark')).toBe(true);
        expect(document.documentElement.style.colorScheme).toBe('dark');
        expect(window.localStorage.getItem(THEME_STORAGE_KEY)).toBe('dark');

        await userEvent.click(screen.getByRole('button', { name: 'تم روشن' }));

        expect(document.documentElement.classList.contains('dark')).toBe(false);
        expect(window.localStorage.getItem(THEME_STORAGE_KEY)).toBe('light');
    });

    it('starts from the saved theme', () => {
        window.localStorage.setItem(THEME_STORAGE_KEY, 'dark');
        render(
            <Shell lang="fa">
                <ThemeToggle />
            </Shell>,
        );

        expect(document.documentElement.classList.contains('dark')).toBe(true);
        expect(screen.getByRole('button', { name: 'تم روشن' }).getAttribute('aria-pressed')).toBe(
            'true',
        );
    });

    it('ignores a corrupt saved value and follows the system (light here)', () => {
        window.localStorage.setItem(THEME_STORAGE_KEY, 'purple');
        render(
            <Shell lang="fa">
                <ThemeToggle />
            </Shell>,
        );

        expect(document.documentElement.classList.contains('dark')).toBe(false);
    });
});
