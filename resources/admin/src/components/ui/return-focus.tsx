import { useEffect, useRef, useState, type RefObject } from 'react';

/**
 * Gives focus back to what opened a dialog (WCAG 2.4.3). Radix only does that for its own
 * `DialogTrigger`; our dialogs are opened by state, and without this the keyboard would start
 * again at the top of the page each time one closes.
 *
 * Render `<RememberOpener {...remember} />` inside the dialog's content and pass
 * `onCloseAutoFocus` to it.
 */
export function useReturnFocus() {
    const openerRef = useRef<HTMLElement | null>(null);
    const pathRef = useRef('');

    function onCloseAutoFocus(event: Event) {
        event.preventDefault();
        // Something else took focus on purpose meanwhile, such as the screen a link opened.
        if (document.activeElement !== null && document.activeElement !== document.body) {
            return;
        }
        const opener = openerRef.current;
        if (pathRef.current === window.location.pathname) {
            opener?.focus();
            if (opener !== document.body && document.activeElement === opener) {
                return;
            }
        }
        // Another screen is open, or the opener is gone (the row of a deleted item) or switched
        // off: then the screen itself.
        const main = document.querySelector('main');
        if (main !== null && !main.hasAttribute('tabindex')) {
            main.tabIndex = -1;
        }
        main?.focus();
    }

    return { remember: { openerRef, pathRef }, onCloseAutoFocus };
}

/** Notes what had focus before the dialog, on its first render: a field in it may take focus. */
export function RememberOpener({
    openerRef,
    pathRef,
}: {
    openerRef: RefObject<HTMLElement | null>;
    pathRef: RefObject<string>;
}) {
    const [before] = useState(() => ({
        element: document.activeElement instanceof HTMLElement ? document.activeElement : null,
        path: window.location.pathname,
    }));
    useEffect(() => {
        openerRef.current = before.element;
        pathRef.current = before.path;
    }, [openerRef, pathRef, before]);
    return null;
}
