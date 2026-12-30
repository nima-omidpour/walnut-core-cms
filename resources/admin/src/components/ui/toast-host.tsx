import { sileo, Toaster as Sileo } from 'sileo';
import 'sileo/styles.css';
import { useEffect, type ComponentProps } from 'react';
import i18n from '../../i18n';
import { useMediaQuery } from '../../lib/use-media-query';
import { connect, type ToastRequest } from './toast-store';

function present({ kind, message, options }: ToastRequest): void {
    const { action, duration } = options;
    const base = {
        // The title is a short heading by kind; the message itself is the expanded text.
        title: i18n.t(`toast.${kind}`),
        description: message,
        duration: duration ?? (kind === 'error' ? 7000 : 4500),
    };
    if (action !== undefined) {
        sileo.action({ ...base, button: { title: action.label, onClick: action.onClick } });
    } else {
        sileo[kind](base);
    }
}

/** The part of the toaster that needs the library; loaded on the first toast. */
export default function ToastHost({ theme }: { theme: ComponentProps<typeof Sileo>['theme'] }) {
    // The child's effects run first, so the library is listening when this connects.
    useEffect(() => connect(present), []);

    // On a phone a toast is as wide as the top bar and would cover its buttons, so it sits below the
    // tallest one: the editor's, which takes two rows.
    const wide = useMediaQuery('(min-width: 768px)');

    return (
        <Sileo position="top-center" offset={wide ? undefined : { top: '7.75rem' }} theme={theme} />
    );
}
