import { sileo, Toaster as Sileo } from 'sileo';
import 'sileo/styles.css';
import i18n from '../../i18n';
import { useTheme } from '../theme-provider';

type ToastOptions = {
    /** A button on the toast, such as "Undo". */
    action?: { label: string; onClick: () => void };
    /** How long it stays, in milliseconds. */
    duration?: number;
};

type Kind = 'success' | 'error' | 'info';

function show(kind: Kind, message: string, options: ToastOptions = {}): string {
    const { action, duration } = options;
    const base = {
        // The title is a short heading by kind; the message itself is the expanded text.
        title: i18n.t(`toast.${kind}`),
        description: message,
        duration: duration ?? (kind === 'error' ? 7000 : 4500),
    };
    if (action !== undefined) {
        return sileo.action({
            ...base,
            button: { title: action.label, onClick: action.onClick },
        });
    }
    return sileo[kind](base);
}

/** Show a toast from anywhere: `toast.success(text)`, `toast.error(text)` or `toast(text, { action })`. */
export const toast = Object.assign(
    (message: string, options?: ToastOptions) => show('info', message, options),
    {
        success: (message: string, options?: ToastOptions) => show('success', message, options),
        error: (message: string, options?: ToastOptions) => show('error', message, options),
    },
);

/** Toast host: top and centre, following the light or dark theme. Toasts come from `toast(...)`. */
export function Toaster() {
    const { resolvedTheme } = useTheme();

    return <Sileo position="top-center" theme={resolvedTheme} />;
}
