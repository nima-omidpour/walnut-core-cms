import { useSyncExternalStore } from 'react';

/** More than this and the pins turn back into the long menu. */
export const PINNED_LIMIT = 5;

const listeners = new Set<() => void>();
/** Holds a value only when the browser refuses to store it, so pinning still works. */
const unsaved = new Map<string, string>();

function read(storageKey: string): string {
    const value = unsaved.get(storageKey);
    if (value !== undefined) {
        return value;
    }
    try {
        return window.localStorage.getItem(storageKey) ?? '[]';
    } catch {
        return '[]';
    }
}

function write(storageKey: string, value: string): void {
    try {
        window.localStorage.setItem(storageKey, value);
        unsaved.delete(storageKey);
    } catch {
        unsaved.set(storageKey, value);
    }
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);
    // Pins changed in another tab.
    window.addEventListener('storage', listener);

    return () => {
        listeners.delete(listener);
        window.removeEventListener('storage', listener);
    };
}

function parse(raw: string): string[] {
    try {
        const value: unknown = JSON.parse(raw);
        return Array.isArray(value)
            ? value.filter((item): item is string => typeof item === 'string')
            : [];
    } catch {
        return [];
    }
}

/**
 * The menu items this user pinned, as nav keys in pinning order. Kept in this browser, apart for
 * each user so people sharing a computer do not see each other's pins.
 */
export function usePinnedNav(userId: number): [string[], (keys: string[]) => void] {
    const storageKey = `walnut.pinned-nav.${userId}`;
    const raw = useSyncExternalStore(subscribe, () => read(storageKey));

    return [parse(raw), (keys) => write(storageKey, JSON.stringify(keys))];
}
