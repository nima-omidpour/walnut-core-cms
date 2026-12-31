import type { AnyExtension, Editor } from '@tiptap/core';
import { Bold as BoldMark } from '@tiptap/extension-bold';
import { Code as CodeMark } from '@tiptap/extension-code';
import { Document } from '@tiptap/extension-document';
import { HardBreak } from '@tiptap/extension-hard-break';
import { Italic as ItalicMark } from '@tiptap/extension-italic';
import { Link as LinkMark } from '@tiptap/extension-link';
import { Paragraph } from '@tiptap/extension-paragraph';
import { Strike as StrikeMark } from '@tiptap/extension-strike';
import { Text } from '@tiptap/extension-text';
import { Underline as UnderlineMark } from '@tiptap/extension-underline';
import { Placeholder, UndoRedo } from '@tiptap/extensions';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import { Bold, Code, Italic, Link2, Strikethrough, Underline, type LucideIcon } from 'lucide-react';
import { useEffect, useId, useMemo, useRef, useState, type KeyboardEvent, type Ref } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '../../components/ui/popover';
import { isSafeUrl } from '../../lib/safe-url';
import { cn } from '../../lib/utils';
import type { RichTextMark } from '../../types/generated';
import { fromTiptapDoc, toTiptapDoc } from './rich-text';
import { Toolbar, ToolbarButton } from './Toolbar';
import type { RichText } from './types';

const MARK_EXTENSIONS: Record<RichTextMark, AnyExtension> = {
    bold: BoldMark,
    italic: ItalicMark,
    underline: UnderlineMark,
    strike: StrikeMark,
    code: CodeMark,
    link: LinkMark.configure({
        openOnClick: false,
        autolink: false,
        // The stored link has only href and target; rel is added when the page is rendered.
        HTMLAttributes: { target: null, rel: null, class: null },
        isAllowedUri: (url) => isSafeUrl(url),
    }),
};

/** The on/off marks, their icons and the shortcuts Tiptap gives them. */
const TOGGLES: { mark: Exclude<RichTextMark, 'link'>; icon: LucideIcon; shortcut: string }[] = [
    { mark: 'bold', icon: Bold, shortcut: 'Ctrl+B' },
    { mark: 'italic', icon: Italic, shortcut: 'Ctrl+I' },
    { mark: 'underline', icon: Underline, shortcut: 'Ctrl+U' },
    { mark: 'strike', icon: Strikethrough, shortcut: 'Ctrl+Shift+S' },
    { mark: 'code', icon: Code, shortcut: 'Ctrl+E' },
];

// One paragraph only: Enter belongs to the block list (a new block), Shift+Enter is a line break.
const SingleParagraph = Document.extend({ content: 'paragraph' });

export type RichTextInputProps = {
    value: RichText;
    onChange: (value: RichText) => void;
    /** The formatting the field allows (its `marks`); the editor offers nothing else. */
    marks: readonly RichTextMark[];
    label: string;
    placeholder?: string;
    className?: string;
    invalid?: boolean;
    describedBy?: string;
    /** Enter pressed (a paragraph adds a new paragraph block after itself). */
    onEnter?: () => void;
    /** Backspace pressed while the field is empty (a paragraph removes itself). */
    onDeleteEmpty?: () => void;
};

/**
 * One paragraph of formatted text on Tiptap, reading and writing stored rich text (ADR 0007).
 * The formatting toolbar offers only the field's marks; each has its Tiptap shortcut
 * (Ctrl+B, Ctrl+I, ...), and Alt+F10 moves to the toolbar. The text direction follows the text
 * (`dir="auto"`), so English inside a Persian page stays left to right.
 */
export function RichTextInput({
    value,
    onChange,
    marks,
    label,
    placeholder,
    className,
    invalid = false,
    describedBy,
    onEnter,
    onDeleteEmpty,
}: RichTextInputProps) {
    const { t } = useTranslation();
    const toolbarRef = useRef<HTMLDivElement>(null);

    // The editor keeps the callback it was created with; always call the latest one.
    const onChangeRef = useRef(onChange);
    useEffect(() => {
        onChangeRef.current = onChange;
    });

    const markKey = marks.join(',');
    const extensions = useMemo(
        () => [
            SingleParagraph,
            Paragraph,
            Text,
            HardBreak,
            UndoRedo,
            Placeholder.configure({ placeholder: placeholder ?? '' }),
            ...markKey
                .split(',')
                .filter((mark): mark is RichTextMark => mark in MARK_EXTENSIONS)
                .map((mark) => MARK_EXTENSIONS[mark]),
        ],
        [markKey, placeholder],
    );

    const attributes: Record<string, string> = {
        role: 'textbox',
        'aria-label': label,
        'aria-multiline': 'false',
        'aria-invalid': invalid ? 'true' : 'false',
        dir: 'auto',
        class: cn(
            'min-h-11 rounded-md border border-input bg-card px-3 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
            invalid && 'border-destructive',
            className,
        ),
    };
    if (describedBy !== undefined) {
        attributes['aria-describedby'] = describedBy;
    }

    const editor = useEditor(
        {
            extensions,
            content: toTiptapDoc(value),
            shouldRerenderOnTransaction: false,
            editorProps: { attributes },
            onUpdate: ({ editor: current }) =>
                onChangeRef.current(fromTiptapDoc(current.getJSON())),
        },
        [extensions],
    );

    // Keep the attributes (label, invalid state) and the writing-flow keys current without
    // recreating the editor. The view's own key handler runs before Tiptap's shortcuts.
    const attributesKey = JSON.stringify(attributes);
    useEffect(() => {
        editor?.setOptions({
            editorProps: {
                attributes: JSON.parse(attributesKey) as Record<string, string>,
                handleKeyDown: (view, event) => {
                    const plain =
                        !event.shiftKey && !event.ctrlKey && !event.metaKey && !event.altKey;
                    if (event.key === 'Enter' && plain && !event.isComposing) {
                        onEnter?.();
                        // Never split: the field holds one paragraph.
                        return true;
                    }
                    if (
                        event.key === 'Backspace' &&
                        plain &&
                        onDeleteEmpty !== undefined &&
                        view.state.doc.firstChild?.childCount === 0
                    ) {
                        onDeleteEmpty();
                        return true;
                    }
                    return false;
                },
            },
        });
    }, [editor, attributesKey, onEnter, onDeleteEmpty]);

    // A value changed from outside (such as undo in the page editor) replaces the text.
    useEffect(() => {
        if (editor === null || editor.isDestroyed) {
            return;
        }
        if (JSON.stringify(fromTiptapDoc(editor.getJSON())) !== JSON.stringify(value)) {
            editor.commands.setContent(toTiptapDoc(value), { emitUpdate: false });
        }
    }, [editor, value]);

    const focusToolbar = (event: KeyboardEvent) => {
        if (event.altKey && event.key === 'F10') {
            event.preventDefault();
            toolbarRef.current?.querySelector<HTMLElement>('button:not([disabled])')?.focus();
        }
    };

    return (
        <div className="group/rich space-y-1" onKeyDown={focusToolbar}>
            {marks.length > 0 && editor !== null && (
                <FormattingToolbar
                    ref={toolbarRef}
                    editor={editor}
                    marks={marks}
                    label={t('blocks.toolbar.formatting', { field: label })}
                />
            )}
            <EditorContent editor={editor} />
        </div>
    );
}

function FormattingToolbar({
    editor,
    marks,
    label,
    ref,
}: {
    editor: Editor;
    marks: readonly RichTextMark[];
    label: string;
    ref: Ref<HTMLDivElement>;
}) {
    const { t } = useTranslation();
    const state = useEditorState({
        editor,
        selector: ({ editor: current }) => ({
            active: Object.fromEntries(marks.map((mark) => [mark, current.isActive(mark)])),
            empty: current.state.selection.empty,
        }),
    });

    return (
        <Toolbar
            ref={ref}
            aria-label={label}
            // Faded until the field or the toolbar has focus, and always reachable by keyboard.
            className="opacity-0 transition-opacity group-focus-within/rich:opacity-100 group-hover/rich:opacity-100"
        >
            {TOGGLES.filter((toggle) => marks.includes(toggle.mark)).map(
                ({ mark, icon: Icon, shortcut }) => (
                    <ToolbarButton
                        key={mark}
                        label={t(`blocks.marks.${mark}`)}
                        shortcut={shortcut}
                        pressed={state.active[mark] ?? false}
                        // Keep the selection in the text when the button is clicked.
                        onMouseDown={(event) => event.preventDefault()}
                        onClick={() => editor.chain().focus().toggleMark(mark).run()}
                    >
                        <Icon className="size-4" aria-hidden />
                    </ToolbarButton>
                ),
            )}
            {marks.includes('link') && (
                <LinkButton
                    editor={editor}
                    pressed={state.active.link ?? false}
                    selectionEmpty={state.empty}
                />
            )}
        </Toolbar>
    );
}

function LinkButton({
    editor,
    pressed,
    selectionEmpty,
}: {
    editor: Editor;
    pressed: boolean;
    selectionEmpty: boolean;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [open, setOpen] = useState(false);
    const [url, setUrl] = useState('');
    const [newTab, setNewTab] = useState(false);
    const [error, setError] = useState(false);

    const openWith = (next: boolean) => {
        if (next) {
            const attrs = editor.getAttributes('link') as { href?: string; target?: string | null };
            setUrl(attrs.href ?? '');
            setNewTab(attrs.target === '_blank');
            setError(false);
        }
        setOpen(next);
    };

    const unlink = () => {
        editor.chain().focus().extendMarkRange('link').unsetLink().run();
        setOpen(false);
    };

    const apply = () => {
        const href = url.trim();
        if (href === '') {
            unlink();
            return;
        }
        if (!isSafeUrl(href)) {
            setError(true);
            return;
        }
        editor
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href, target: newTab ? '_blank' : null })
            .run();
        setOpen(false);
    };

    return (
        <Popover open={open} onOpenChange={openWith}>
            <PopoverTrigger asChild>
                <ToolbarButton
                    label={t('blocks.marks.link')}
                    pressed={pressed}
                    // A link needs selected text, or the cursor on an existing link.
                    disabled={!pressed && selectionEmpty}
                    onMouseDown={(event) => event.preventDefault()}
                >
                    <Link2 className="size-4" aria-hidden />
                </ToolbarButton>
            </PopoverTrigger>
            <PopoverContent aria-label={t('blocks.marks.link')} className="w-80">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        apply();
                    }}
                    className="space-y-2"
                >
                    <label htmlFor={`${id}-url`} className="text-sm text-muted-foreground">
                        {t('blocks.link.url')}
                    </label>
                    <Input
                        id={`${id}-url`}
                        dir="ltr"
                        inputMode="url"
                        value={url}
                        placeholder={t('blocks.link.placeholder')}
                        aria-invalid={error}
                        onChange={(event) => {
                            setUrl(event.target.value);
                            setError(false);
                        }}
                    />
                    {error && (
                        <p role="alert" className="text-sm text-destructive">
                            {t('blocks.errors.unsafeUrl')}
                        </p>
                    )}
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={newTab}
                            onChange={(event) => setNewTab(event.target.checked)}
                        />
                        {t('blocks.button.newTab')}
                    </label>
                    <div className="flex gap-2">
                        <Button type="submit" size="sm">
                            {t('blocks.link.apply')}
                        </Button>
                        {pressed && (
                            <Button type="button" size="sm" variant="outline" onClick={unlink}>
                                {t('blocks.link.remove')}
                            </Button>
                        )}
                    </div>
                </form>
            </PopoverContent>
        </Popover>
    );
}
