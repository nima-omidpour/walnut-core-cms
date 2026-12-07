/** What `toast(...)` was asked to show, held until the toast library has loaded. */

export type ToastOptions = {
    /** A button on the toast, such as "Undo". */
    action?: { label: string; onClick: () => void };
    /** How long it stays, in milliseconds. */
    duration?: number;
};

export type ToastKind = 'success' | 'error' | 'info';

export type ToastRequest = { kind: ToastKind; message: string; options: ToastOptions };

type Announcement = { id: number; text: string };

const listeners = new Set<() => void>();
const pending: ToastRequest[] = [];
let deliver: ((request: ToastRequest) => void) | null = null;
let isRequested = false;
let latest: Announcement | null = null;

export function show(kind: ToastKind, message: string, options: ToastOptions = {}): void {
    const request = { kind, message, options };
    isRequested = true;
    latest = { id: (latest?.id ?? 0) + 1, text: message };
    if (deliver === null) {
        pending.push(request);
    } else {
        deliver(request);
    }
    listeners.forEach((listener) => listener());
}

/** The loaded host takes over: it gets what is waiting, then every later toast. */
export function connect(handler: (request: ToastRequest) => void): () => void {
    deliver = handler;
    pending.splice(0).forEach(handler);

    return () => {
        deliver = null;
    };
}

export function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

export const requested = (): boolean => isRequested;
export const announcement = (): Announcement | null => latest;
