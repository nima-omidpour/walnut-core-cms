import type { AnyExtension } from '@tiptap/core';
import { Bold } from '@tiptap/extension-bold';
import { Code } from '@tiptap/extension-code';
import { Document } from '@tiptap/extension-document';
import { HardBreak } from '@tiptap/extension-hard-break';
import { Italic } from '@tiptap/extension-italic';
import { Link } from '@tiptap/extension-link';
import { Paragraph } from '@tiptap/extension-paragraph';
import { Strike } from '@tiptap/extension-strike';
import { Text } from '@tiptap/extension-text';
import { Underline } from '@tiptap/extension-underline';
import { Placeholder, UndoRedo } from '@tiptap/extensions';
import { EditorContent, useEditor } from '@tiptap/react';
import { useEffect, useMemo, useRef } from 'react';
import { isSafeUrl } from '../../lib/safe-url';
import { cn } from '../../lib/utils';
import type { RichTextMark } from '../../types/generated';
import { fromTiptapDoc, toTiptapDoc } from './rich-text';
import type { RichText } from './types';

const MARK_EXTENSIONS: Record<RichTextMark, AnyExtension> = {
    bold: Bold,
    italic: Italic,
    underline: Underline,
    strike: Strike,
    code: Code,
    link: Link.configure({
        openOnClick: false,
        autolink: false,
        // The stored link has only href and target; rel is added when the page is rendered.
        HTMLAttributes: { target: null, rel: null, class: null },
        isAllowedUri: (url) => isSafeUrl(url),
    }),
};

// One paragraph only: Enter does nothing, Shift+Enter adds a line break.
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
};

/**
 * One line of formatted text on Tiptap, reading and writing stored rich text (ADR 0007).
 * Keyboard shortcuts come with each mark (Ctrl+B, Ctrl+I, ...). The text direction follows the
 * text (`dir="auto"`), so English inside a Persian page stays left to right.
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
}: RichTextInputProps) {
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

    // Keep the attributes (label, invalid state) current without recreating the editor.
    const attributesKey = JSON.stringify(attributes);
    useEffect(() => {
        editor?.setOptions({
            editorProps: { attributes: JSON.parse(attributesKey) as Record<string, string> },
        });
    }, [editor, attributesKey]);

    // A value changed from outside (such as undo in the page editor) replaces the text.
    useEffect(() => {
        if (editor === null || editor.isDestroyed) {
            return;
        }
        if (JSON.stringify(fromTiptapDoc(editor.getJSON())) !== JSON.stringify(value)) {
            editor.commands.setContent(toTiptapDoc(value), { emitUpdate: false });
        }
    }, [editor, value]);

    return <EditorContent editor={editor} />;
}
