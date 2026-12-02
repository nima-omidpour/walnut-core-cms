// @vitest-environment jsdom
import { act, cleanup, fireEvent, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vitest';
import { validateDocument } from './schema';
import {
    definitions,
    fakeMedia,
    renderEditor,
    savedBlocks,
    stored,
    t,
    text,
    tiptapOf,
} from './test-utils';

afterEach(() => {
    cleanup();
});

/** The editor's JSON, checked with the same rules the server applies. */
function expectValid() {
    expect(validateDocument(savedBlocks(), definitions)).toEqual({});
}

const region = (name: string) => screen.getByRole('region', { name });
const textbox = (name: string, scope: HTMLElement = document.body) =>
    within(scope).getByRole('textbox', { name });

describe('every core block', () => {
    const insertable = [...definitions.values()].filter((d) => d.parents === null);

    it.each(insertable.map((d) => d.name))('%s: starts empty and valid', async (name) => {
        renderEditor([]);

        await userEvent.click(screen.getByRole('button', { name: t('blocks.add') }));
        await userEvent.click(screen.getByRole('button', { name: t(`blocks.${name}.label`) }));

        expect(region(t(`blocks.${name}.label`))).toBeTruthy();
        expect(savedBlocks()[0]).toMatchObject({ type: name, v: 1 });
        expectValid();
    });
});

describe('paragraph', () => {
    it('renders its text, and shows the "/" hint when empty', () => {
        renderEditor([
            stored('paragraph', { text: text('سلام دنیا') }),
            stored('paragraph', {}, 'paragraph-0002'),
        ]);

        const [full, empty] = screen.getAllByRole('textbox', { name: t('blocks.paragraph.text') });
        expect(full!.textContent).toBe('سلام دنیا');
        expect(empty!.querySelector('p')?.getAttribute('data-placeholder')).toBe(
            t('blocks.paragraph.placeholder'),
        );
    });

    it('saves formatted text as valid JSON', () => {
        renderEditor([stored('paragraph', { text: text('سلام') })]);
        const editor = tiptapOf(textbox(t('blocks.paragraph.text')));

        act(() => {
            editor.chain().focus('end').insertContent(' دنیا').selectAll().toggleItalic().run();
        });

        expect(savedBlocks()[0]!.attrs.text).toEqual([
            { type: 'text', text: 'سلام دنیا', marks: [{ type: 'italic' }] },
        ]);
        expectValid();
    });
});

describe('quote', () => {
    it('renders, edits and saves valid JSON', async () => {
        renderEditor([stored('quote', { text: text('دانستن کافی نیست'), citation: 'گوته' })]);

        expect(textbox(t('blocks.quote.text')).textContent).toBe('دانستن کافی نیست');
        const citation = screen.getByLabelText(t('blocks.quote.citation'));
        expect((citation as HTMLInputElement).value).toBe('گوته');

        await userEvent.clear(citation);
        await userEvent.type(citation, 'یوهان ولفگانگ فون گوته');

        expect(savedBlocks()[0]!.attrs.citation).toBe('یوهان ولفگانگ فون گوته');
        expectValid();
    });
});

describe('divider', () => {
    it('renders its style and saves a new one', async () => {
        renderEditor([stored('divider', { style: 'dots' })]);

        const dots = screen.getByRole('button', { name: t('blocks.divider.styles.dots') });
        expect(dots.getAttribute('aria-pressed')).toBe('true');
        await userEvent.click(
            screen.getByRole('button', { name: t('blocks.divider.styles.space') }),
        );

        expect(savedBlocks()[0]!.attrs).toEqual({ style: 'space' });
        expectValid();
    });
});

describe('html', () => {
    it('edits code left to right and saves it as text', async () => {
        renderEditor([stored('html', { html: '<p>قدیمی</p>' })]);

        const code = screen.getByLabelText(t('blocks.html.code')) as HTMLTextAreaElement;
        expect(code.value).toBe('<p>قدیمی</p>');
        expect(code.getAttribute('dir')).toBe('ltr');
        await userEvent.clear(code);
        await userEvent.type(code, '<iframe title="map"></iframe>');

        expect(savedBlocks()[0]!.attrs.html).toBe('<iframe title="map"></iframe>');
        expectValid();
    });
});

describe('call to action', () => {
    it('renders, edits and saves valid JSON, and flags an unsafe link', async () => {
        renderEditor([
            stored('cta', { title: 'مشاوره رایگان', button_label: 'تماس', button_url: '/contact' }),
        ]);

        expect((screen.getByLabelText(t('blocks.cta.title')) as HTMLInputElement).value).toBe(
            'مشاوره رایگان',
        );
        await userEvent.click(screen.getByRole('button', { name: t('blocks.cta.tones.subtle') }));
        act(() => {
            tiptapOf(textbox(t('blocks.cta.text')))
                .chain()
                .focus()
                .insertContent('همین امروز تماس بگیرید')
                .run();
        });
        expect(savedBlocks()[0]!.attrs).toMatchObject({
            tone: 'subtle',
            text: text('همین امروز تماس بگیرید'),
        });
        expectValid();

        const url = screen.getByLabelText(t('blocks.cta.buttonUrl'));
        await userEvent.clear(url);
        await userEvent.type(url, 'javascript:alert(1)');
        expect(await screen.findByText(t('blocks.errors.unsafeUrl'))).toBeTruthy();
        expect(validateDocument(savedBlocks(), definitions)).toHaveProperty(
            ['content.0.attrs.button_url', 'code'],
            'unsafeUrl',
        );
    });
});

describe('image', () => {
    it('says the media library is not available yet when there is none', () => {
        renderEditor([stored('image', {})]);

        expect(
            (screen.getByRole('button', { name: t('blocks.media.choose') }) as HTMLButtonElement)
                .disabled,
        ).toBe(true);
        expect(screen.getByText(t('blocks.media.unavailable'))).toBeTruthy();
    });

    it('takes an image from the media library and saves valid JSON', async () => {
        renderEditor([stored('image', {})], {
            media: fakeMedia([{ id: 7, url: '/m/7.jpg', alt: 'لوگو' }]),
        });

        await userEvent.click(screen.getByRole('button', { name: t('blocks.media.choose') }));
        const alt = await screen.findByLabelText(t('blocks.image.alt'));
        expect((alt as HTMLInputElement).value).toBe('لوگو');
        await userEvent.type(alt, ' شرکت');
        await userEvent.click(screen.getByRole('button', { name: t('blocks.image.sizes.wide') }));

        expect(savedBlocks()[0]!.attrs).toMatchObject({
            media_id: 7,
            alt: 'لوگو شرکت',
            size: 'wide',
        });
        expectValid();
    });

    it('renders a stored image and flags an unsafe link', async () => {
        renderEditor([stored('image', { media_id: 3, alt: 'دفتر' })]);

        expect(screen.getByText(t('blocks.media.item', { id: '۳' }))).toBeTruthy();
        await userEvent.type(screen.getByLabelText(t('blocks.image.link')), 'data:text/html,x');

        expect(await screen.findByText(t('blocks.errors.unsafeUrl'))).toBeTruthy();
    });
});

describe('gallery', () => {
    it('adds, reorders and removes images and saves valid JSON', async () => {
        renderEditor([stored('gallery', {})], {
            media: fakeMedia([
                { id: 1, url: '/m/1.jpg', alt: 'یک' },
                { id: 2, url: '/m/2.jpg', alt: 'دو' },
            ]),
        });
        expect(screen.getByText(t('blocks.media.emptyMany'))).toBeTruthy();

        await userEvent.click(screen.getByRole('button', { name: t('blocks.media.chooseMany') }));
        await userEvent.click(
            await screen.findByRole('button', {
                name: t('blocks.gallery.moveEarlier', { number: '۲' }),
            }),
        );
        expect(
            (savedBlocks()[0]!.attrs.images as { media_id: number }[]).map((i) => i.media_id),
        ).toEqual([2, 1]);

        await userEvent.click(
            screen.getByRole('button', { name: t('blocks.gallery.remove', { number: '۱' }) }),
        );
        await userEvent.click(screen.getByRole('button', { name: '۴' }));

        expect(savedBlocks()[0]!.attrs).toEqual({
            images: [{ media_id: 1, alt: 'یک', caption: '' }],
            columns: 4,
        });
        expectValid();
    });
});

describe('video', () => {
    it('lists the allowed services when empty', () => {
        renderEditor([stored('video', {})]);

        expect(
            screen.getByText(
                t('blocks.video.hint', { providers: t('blocks.video.providers.aparat') }),
            ),
        ).toBeTruthy();
    });

    it('turns a pasted address into the provider and id', async () => {
        renderEditor([stored('video', {})]);

        await userEvent.type(
            screen.getByLabelText(t('blocks.video.address')),
            'https://www.aparat.com/v/abC12',
        );
        await userEvent.type(screen.getByLabelText(t('blocks.video.title')), 'معرفی');

        expect(savedBlocks()[0]!.attrs).toMatchObject({
            provider: 'aparat',
            video_id: 'abC12',
            title: 'معرفی',
        });
        expectValid();
    });

    it('refuses addresses it does not know or services the site does not allow', async () => {
        renderEditor([stored('video', { provider: 'aparat', video_id: 'abC12' })]);
        const address = screen.getByLabelText(t('blocks.video.address')) as HTMLInputElement;
        expect(address.value).toBe('https://www.aparat.com/v/abC12');

        await userEvent.clear(address);
        await userEvent.type(address, 'https://youtu.be/dQw4w9WgXcQ');
        expect(screen.getByRole('alert').textContent).toBe(
            t('blocks.video.notAllowed', { providers: t('blocks.video.providers.aparat') }),
        );
        expect(savedBlocks()[0]!.attrs.video_id).toBe('');

        await userEvent.clear(address);
        await userEvent.type(address, '<iframe src="x">');
        expect(screen.getByRole('alert').textContent).toBe(t('blocks.video.unknown'));
    });
});

describe('questions and answers', () => {
    it('renders stored items', () => {
        renderEditor([
            stored('faq', { items: [{ question: 'ساعت کاری؟', answer: text('۹ تا ۱۷') }] }),
        ]);

        expect((screen.getByLabelText(t('blocks.faq.question')) as HTMLInputElement).value).toBe(
            'ساعت کاری؟',
        );
        expect(textbox(t('blocks.faq.answer')).textContent).toBe('۹ تا ۱۷');
    });

    it('adds, reorders and removes questions and saves valid JSON', async () => {
        renderEditor([stored('faq', {})]);
        expect(screen.getByText(t('blocks.faq.empty'))).toBeTruthy();

        await userEvent.click(screen.getByRole('button', { name: t('blocks.faq.add') }));
        await userEvent.type(screen.getByLabelText(t('blocks.faq.question')), 'اول؟');
        await userEvent.click(screen.getByRole('button', { name: t('blocks.faq.add') }));
        await userEvent.type(screen.getAllByLabelText(t('blocks.faq.question'))[1]!, 'دوم؟');
        act(() => {
            tiptapOf(screen.getAllByRole('textbox', { name: t('blocks.faq.answer') })[1]!)
                .chain()
                .focus()
                .insertContent('پاسخ')
                .run();
        });
        await userEvent.click(
            screen.getByRole('button', { name: t('blocks.faq.moveUp', { number: '۲' }) }),
        );

        expect(savedBlocks()[0]!.attrs.items).toEqual([
            { question: 'دوم؟', answer: text('پاسخ') },
            { question: 'اول؟', answer: [] },
        ]);
        expectValid();

        await userEvent.click(
            screen.getByRole('button', { name: t('blocks.faq.remove', { number: '۲' }) }),
        );
        expect(savedBlocks()[0]!.attrs.items).toHaveLength(1);
    });

    it('flags a question left empty', async () => {
        renderEditor([stored('faq', {})]);
        await userEvent.click(screen.getByRole('button', { name: t('blocks.faq.add') }));

        expect(validateDocument(savedBlocks(), definitions)).toHaveProperty(
            ['content.0.attrs.items', 'code'],
            'required',
        );
    });
});

describe('columns', () => {
    it('start with one column per part of the layout', async () => {
        renderEditor([]);
        await userEvent.click(screen.getByRole('button', { name: t('blocks.add') }));
        await userEvent.click(screen.getByRole('button', { name: t('blocks.columns.label') }));

        expect(savedBlocks()[0]!.children!.map((c) => c.type)).toEqual(['column', 'column']);
        expect(
            screen.getByRole('group', { name: t('blocks.columns.column', { number: '۱' }) }),
        ).toBeTruthy();
        expectValid();
    });

    it('hold blocks inside their columns, but not other columns', async () => {
        renderEditor([
            stored('columns', {}, 'columns-0001', [
                stored('column', {}, 'column-0001', []),
                stored('column', {}, 'column-0002', []),
            ]),
        ]);
        const first = screen.getByRole('group', {
            name: t('blocks.columns.column', { number: '۱' }),
        });

        await userEvent.click(within(first).getByRole('button', { name: t('blocks.add') }));
        expect(screen.queryByRole('button', { name: t('blocks.columns.label') })).toBeNull();
        await userEvent.click(screen.getByRole('button', { name: t('blocks.heading.label') }));
        act(() => {
            tiptapOf(textbox(t('blocks.heading.text'), first))
                .chain()
                .focus()
                .insertContent('داخل ستون')
                .run();
        });

        const columns = savedBlocks()[0]!;
        expect(columns.children![0]!.children).toEqual([
            expect.objectContaining({
                type: 'heading',
                attrs: expect.objectContaining({ text: text('داخل ستون') }),
            }),
        ]);
        expect(columns.children![1]!.children).toEqual([]);
        expectValid();
    });

    it('renders nested blocks from JSON', () => {
        renderEditor([
            stored('columns', {}, 'columns-0001', [
                stored('column', {}, 'column-0001', [stored('paragraph', { text: text('چپ') })]),
                stored('column', {}, 'column-0002', [stored('quote', { text: text('راست') })]),
            ]),
        ]);

        const second = screen.getByRole('group', {
            name: t('blocks.columns.column', { number: '۲' }),
        });
        expect(textbox(t('blocks.quote.text'), second).textContent).toBe('راست');
    });

    it('add columns for a wider layout, and keep content when the layout narrows', async () => {
        renderEditor([
            stored('columns', {}, 'columns-0001', [
                stored('column', {}, 'column-0001', [
                    stored('paragraph', { text: text('یک') }, 'paragraph-0001'),
                ]),
                stored('column', {}, 'column-0002', [
                    stored('paragraph', { text: text('دو') }, 'paragraph-0002'),
                ]),
            ]),
        ]);

        await userEvent.click(screen.getByRole('button', { name: '۳۳ / ۳۳ / ۳۳' }));
        expect(savedBlocks()[0]!.children).toHaveLength(3);
        expectValid();

        const third = screen.getByRole('group', {
            name: t('blocks.columns.column', { number: '۳' }),
        });
        await userEvent.click(within(third).getByRole('button', { name: t('blocks.add') }));
        await userEvent.click(screen.getByRole('button', { name: t('blocks.divider.label') }));

        await userEvent.click(screen.getByRole('button', { name: '۵۰ / ۵۰' }));
        const columns = savedBlocks()[0]!.children!;
        expect(columns).toHaveLength(2);
        expect(columns[1]!.children!.map((b) => b.type)).toEqual(['paragraph', 'divider']);
        expectValid();
    });
});

describe('reordering', () => {
    const three = () => [
        stored('paragraph', { text: text('یک') }, 'paragraph-0001'),
        stored('heading', { text: text('دو') }, 'heading-0001'),
        stored('divider', {}, 'divider-0001'),
    ];
    const order = () => savedBlocks().map((block) => block.id);

    it('moves blocks with the toolbar buttons', async () => {
        renderEditor(three());

        await userEvent.click(
            within(region(t('blocks.paragraph.label'))).getByRole('button', {
                name: t('blocks.actions.moveDown'),
            }),
        );
        expect(order()).toEqual(['heading-0001', 'paragraph-0001', 'divider-0001']);

        await userEvent.click(
            within(region(t('blocks.divider.label'))).getByRole('button', {
                name: t('blocks.actions.moveUp'),
            }),
        );
        expect(order()).toEqual(['heading-0001', 'divider-0001', 'paragraph-0001']);
    });

    it('cannot move the first block up or the last block down', () => {
        renderEditor(three());

        const up = within(region(t('blocks.paragraph.label'))).getByRole('button', {
            name: t('blocks.actions.moveUp'),
        });
        const down = within(region(t('blocks.divider.label'))).getByRole('button', {
            name: t('blocks.actions.moveDown'),
        });
        expect((up as HTMLButtonElement).disabled && (down as HTMLButtonElement).disabled).toBe(
            true,
        );
    });
});

describe('keyboard shortcuts', () => {
    it('Alt+↓ and Alt+↑ move the block holding the focus, and keep it focused', async () => {
        renderEditor([
            stored('paragraph', { text: text('یک') }, 'paragraph-0001'),
            stored('divider', {}, 'divider-0001'),
        ]);
        const paragraph = textbox(t('blocks.paragraph.text'));

        fireEvent.keyDown(paragraph, { key: 'ArrowDown', altKey: true });
        expect(savedBlocks().map((b) => b.id)).toEqual(['divider-0001', 'paragraph-0001']);
        await waitFor(() =>
            expect(region(t('blocks.paragraph.label')).contains(document.activeElement)).toBe(true),
        );

        fireEvent.keyDown(document.activeElement!, { key: 'ArrowUp', altKey: true });
        expect(savedBlocks().map((b) => b.id)).toEqual(['paragraph-0001', 'divider-0001']);
    });

    it('Ctrl+Shift+D duplicates a block with new ids, and Ctrl+Shift+Backspace removes it with undo', async () => {
        renderEditor([stored('heading', { text: text('سلام') }, 'heading-0001')]);
        const heading = textbox(t('blocks.heading.text'));

        fireEvent.keyDown(heading, { key: 'D', code: 'KeyD', ctrlKey: true, shiftKey: true });
        const [original, copy] = savedBlocks();
        expect(copy).toMatchObject({ type: 'heading', attrs: original!.attrs });
        expect(copy!.id).not.toBe(original!.id);
        expectValid();

        fireEvent.keyDown(heading, { key: 'Backspace', ctrlKey: true, shiftKey: true });
        expect(savedBlocks().map((b) => b.id)).toEqual([copy!.id]);

        await userEvent.click(await screen.findByRole('button', { name: t('blocks.undo') }));
        expect(savedBlocks().map((b) => b.id)).toEqual(['heading-0001', copy!.id]);
    });

    it('Ctrl+B makes the selected text bold and lights up the toolbar button', async () => {
        renderEditor([stored('paragraph', { text: text('مهم') })]);
        const paragraph = textbox(t('blocks.paragraph.text'));
        act(() => {
            tiptapOf(paragraph).chain().focus().selectAll().run();
        });

        fireEvent.keyDown(paragraph, { key: 'b', code: 'KeyB', ctrlKey: true });

        expect(savedBlocks()[0]!.attrs.text).toEqual([
            { type: 'text', text: 'مهم', marks: [{ type: 'bold' }] },
        ]);
        await waitFor(() =>
            expect(
                screen
                    .getByRole('button', { name: t('blocks.marks.bold') })
                    .getAttribute('aria-pressed'),
            ).toBe('true'),
        );
    });

    it('Enter in a paragraph starts a new paragraph, and Backspace in an empty one removes it', async () => {
        renderEditor([stored('paragraph', { text: text('یک') }, 'paragraph-0001')]);
        const first = textbox(t('blocks.paragraph.text'));
        act(() => {
            tiptapOf(first).commands.focus('end');
        });

        fireEvent.keyDown(first, { key: 'Enter', code: 'Enter' });
        expect(savedBlocks().map((b) => b.type)).toEqual(['paragraph', 'paragraph']);
        const second = screen.getAllByRole('textbox', { name: t('blocks.paragraph.text') })[1]!;
        await waitFor(() => expect(document.activeElement).toBe(second));

        fireEvent.keyDown(second, { key: 'Backspace', code: 'Backspace' });
        expect(savedBlocks().map((b) => b.id)).toEqual(['paragraph-0001']);
        await waitFor(() => expect(document.activeElement).toBe(first));
    });

    it('"/" in an empty paragraph opens the block picker, and the choice replaces the paragraph', async () => {
        renderEditor([stored('paragraph', {}, 'paragraph-0001')]);

        fireEvent.keyDown(textbox(t('blocks.paragraph.text')), { key: '/' });
        const search = await screen.findByRole('textbox', { name: t('blocks.inserter.search') });
        await userEvent.type(search, 'نقل{Enter}');

        expect(savedBlocks().map((b) => b.type)).toEqual(['quote']);
        await waitFor(() => expect(document.activeElement).toBe(textbox(t('blocks.quote.text'))));
    });
});

describe('toolbars in right-to-left', () => {
    const toolbarFor = (block: string) =>
        screen.getByRole('toolbar', { name: t('blocks.actions.label', { block }) });

    it('move to the next button with ← in Persian', async () => {
        renderEditor([
            stored('paragraph', { text: text('یک') }),
            stored('divider', {}, 'divider-0001'),
        ]);
        const toolbar = toolbarFor(t('blocks.paragraph.label'));
        const down = within(toolbar).getByRole('button', { name: t('blocks.actions.moveDown') });
        act(() => down.focus());

        await userEvent.keyboard('{ArrowLeft}');
        expect(document.activeElement).toBe(
            within(toolbar).getByRole('button', { name: t('blocks.actions.insertAfter') }),
        );
        await userEvent.keyboard('{ArrowRight}');
        expect(document.activeElement).toBe(down);
    });

    it('move to the next button with → in English', async () => {
        await import('../../i18n').then(({ default: i18n }) => i18n.changeLanguage('en'));
        try {
            renderEditor(
                [stored('paragraph', { text: text('one') }), stored('divider', {}, 'divider-0001')],
                { lang: 'en' },
            );
            const toolbar = toolbarFor(t('blocks.paragraph.label'));
            const down = within(toolbar).getByRole('button', {
                name: t('blocks.actions.moveDown'),
            });
            act(() => down.focus());

            await userEvent.keyboard('{ArrowRight}');
            expect(document.activeElement).toBe(
                within(toolbar).getByRole('button', { name: t('blocks.actions.insertAfter') }),
            );
        } finally {
            await import('../../i18n').then(({ default: i18n }) => i18n.changeLanguage('fa'));
        }
    });

    it('offer only the formatting the field allows, in reading order', () => {
        renderEditor([stored('quote', { text: text('x') })]);

        const formatting = screen.getByRole('toolbar', {
            name: t('blocks.toolbar.formatting', { field: t('blocks.quote.text') }),
        });
        expect(
            within(formatting)
                .getAllByRole('button')
                .map((b) => b.getAttribute('aria-label')),
        ).toEqual([t('blocks.marks.bold'), t('blocks.marks.italic'), t('blocks.marks.link')]);
    });
});

describe('links in rich text', () => {
    it('apply a safe address and refuse an unsafe one', async () => {
        renderEditor([stored('paragraph', { text: text('درباره ما') })]);
        const paragraph = textbox(t('blocks.paragraph.text'));
        act(() => {
            tiptapOf(paragraph).chain().focus().selectAll().run();
        });

        await userEvent.click(await screen.findByRole('button', { name: t('blocks.marks.link') }));
        const url = await screen.findByLabelText(t('blocks.link.url'));
        await userEvent.type(url, 'javascript:alert(1){Enter}');
        expect(screen.getByText(t('blocks.errors.unsafeUrl'))).toBeTruthy();

        await userEvent.clear(url);
        await userEvent.type(url, '/about{Enter}');

        expect(savedBlocks()[0]!.attrs.text).toEqual([
            {
                type: 'text',
                text: 'درباره ما',
                marks: [{ type: 'link', attrs: { href: '/about', target: null } }],
            },
        ]);
        expectValid();
    });
});
