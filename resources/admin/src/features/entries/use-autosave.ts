import { useEffect, useRef } from 'react';

/** How often the editor autosaves (docs/05). */
export const AUTOSAVE_INTERVAL_MS = 30_000;

/**
 * Calls `save` every 30 seconds while there are unsaved changes. A tick is skipped when nothing
 * changed, while a save is still running, or while `enabled` is false (no permission, an edit
 * conflict, a new entry without a title). The latest values are read through refs, so the timer
 * is set up once and never restarts on a re-render.
 */
export function useAutosave({
    dirty,
    enabled,
    save,
    intervalMs = AUTOSAVE_INTERVAL_MS,
}: {
    dirty: boolean;
    enabled: boolean;
    save: () => Promise<unknown>;
    intervalMs?: number;
}): void {
    const latest = useRef({ dirty, enabled, save });
    const running = useRef(false);

    useEffect(() => {
        latest.current = { dirty, enabled, save };
    });

    useEffect(() => {
        const timer = window.setInterval(() => {
            const { dirty: hasChanges, enabled: allowed, save: run } = latest.current;
            if (!hasChanges || !allowed || running.current) {
                return;
            }
            running.current = true;
            // Failures are shown by the caller's save status; the next tick tries again.
            run()
                .catch(() => undefined)
                .finally(() => {
                    running.current = false;
                });
        }, intervalMs);

        return () => window.clearInterval(timer);
    }, [intervalMs]);
}
