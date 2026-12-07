import { lazy, Suspense, useSyncExternalStore } from 'react';
import { useTheme } from '../theme-provider';
import { announcement, requested, show, subscribe, type ToastOptions } from './toast-store';

// The toast library and its animation engine are large, so they load with the first toast and stay
// out of the initial bundle (docs/05).
const ToastHost = lazy(() => import('./toast-host'));

/** Show a toast from anywhere: `toast.success(text)`, `toast.error(text)` or `toast(text, { action })`. */
export const toast = Object.assign(
    (message: string, options?: ToastOptions) => show('info', message, options),
    {
        success: (message: string, options?: ToastOptions) => show('success', message, options),
        error: (message: string, options?: ToastOptions) => show('error', message, options),
    },
);

/**
 * Toast host: top and centre, following the light or dark theme. Toasts come from `toast(...)`.
 * The toast library announces nothing, so the message is also put in a live region that exists
 * before the first toast (WCAG 4.1.3).
 */
export function Toaster() {
    const { resolvedTheme } = useTheme();
    const isRequested = useSyncExternalStore(subscribe, requested);
    const message = useSyncExternalStore(subscribe, announcement);

    return (
        <>
            <div role="status" className="sr-only">
                {/* A new key replaces the node, so the same message twice is read twice. */}
                {message !== null && <p key={message.id}>{message.text}</p>}
            </div>
            {isRequested && (
                <Suspense fallback={null}>
                    <ToastHost theme={resolvedTheme} />
                </Suspense>
            )}
        </>
    );
}
