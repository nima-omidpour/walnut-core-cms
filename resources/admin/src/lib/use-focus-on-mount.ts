import { useEffect, useRef, type RefObject } from 'react';

/**
 * For a part of a screen that replaces the button that opened it: focus moves to it, or the
 * keyboard would start again at the top of the page. Put the ref on an element with
 * `tabIndex={-1}`.
 */
export function useFocusOnMount<T extends HTMLElement>(): RefObject<T | null> {
    const ref = useRef<T>(null);
    useEffect(() => ref.current?.focus(), []);
    return ref;
}
