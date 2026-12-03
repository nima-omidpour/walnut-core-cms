// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vitest';
import { renderEditor, stored, t } from './test-utils';

afterEach(() => {
    cleanup();
});

describe('blocks that need a permission', () => {
    it('are not offered to a user without it', async () => {
        renderEditor([], { permissions: new Set(['content.update']) });

        await userEvent.click(screen.getByRole('button', { name: t('blocks.add') }));

        expect(screen.queryByRole('button', { name: t('blocks.html.label') })).toBeNull();
        expect(screen.getByRole('button', { name: t('blocks.paragraph.label') })).toBeTruthy();
    });

    it('are offered to a user with it', async () => {
        renderEditor([], { permissions: new Set(['content.html']) });

        await userEvent.click(screen.getByRole('button', { name: t('blocks.add') }));

        expect(screen.getByRole('button', { name: t('blocks.html.label') })).toBeTruthy();
    });

    it('stay on the page read-only for a user without it', () => {
        renderEditor([stored('html', { html: '<p>admin</p>' })], { permissions: new Set() });

        expect(screen.getByText(t('blocks.html.readOnly'))).toBeTruthy();
        expect(screen.queryByLabelText(t('blocks.html.code'))).toBeNull();
        expect(screen.getByText('<p>admin</p>')).toBeTruthy();
    });
});
