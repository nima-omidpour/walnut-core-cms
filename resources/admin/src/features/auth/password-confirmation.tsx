import {
    createContext,
    lazy,
    Suspense,
    useCallback,
    useContext,
    useMemo,
    useRef,
    useState,
    type ReactNode,
} from 'react';
import { isAxiosError } from 'axios';
import { Dialog, DialogContent } from '../../components/ui/dialog';
import type { ApiError } from '../../types/api';

// The form (and with it the form kit and Zod) only loads when a 423 actually asks for a password.
const ConfirmPasswordForm = lazy(() => import('./ConfirmPasswordForm'));

type Ask = () => Promise<boolean>;

const PasswordContext = createContext<Ask | null>(null);

/** Sensitive changes answer 423 until the person re-enters their password (docs/04, rule 5). */
export function isPasswordConfirmationRequired(error: unknown): boolean {
    return (
        isAxiosError<ApiError>(error) &&
        error.response?.status === 423 &&
        error.response.data?.code === 'password_confirmation_required'
    );
}

/**
 * Opens the password dialog and resolves to whether it was confirmed. Mounted once, around the app.
 */
export function PasswordConfirmationProvider({ children }: { children: ReactNode }) {
    const [open, setOpen] = useState(false);
    const resolver = useRef<((confirmed: boolean) => void) | null>(null);

    const ask = useCallback<Ask>(
        () =>
            new Promise<boolean>((resolve) => {
                resolver.current = resolve;
                setOpen(true);
            }),
        [],
    );

    const finish = useCallback((confirmed: boolean) => {
        setOpen(false);
        resolver.current?.(confirmed);
        resolver.current = null;
    }, []);

    const value = useMemo(() => ask, [ask]);

    return (
        <PasswordContext.Provider value={value}>
            {children}
            <Dialog open={open} onOpenChange={(next) => !next && finish(false)}>
                <DialogContent>
                    {open && (
                        <Suspense fallback={null}>
                            <ConfirmPasswordForm onDone={finish} />
                        </Suspense>
                    )}
                </DialogContent>
            </Dialog>
        </PasswordContext.Provider>
    );
}

/**
 * Runs a sensitive request. If it answers 423, asks for the password once and runs it again.
 * Needs PasswordConfirmationProvider above it.
 */
export function useConfirmedRun(): <T>(action: () => Promise<T>) => Promise<T> {
    const ask = useContext(PasswordContext);

    return useCallback(
        async <T,>(action: () => Promise<T>): Promise<T> => {
            try {
                return await action();
            } catch (error) {
                if (ask !== null && isPasswordConfirmationRequired(error) && (await ask())) {
                    return action();
                }
                throw error;
            }
        },
        [ask],
    );
}
