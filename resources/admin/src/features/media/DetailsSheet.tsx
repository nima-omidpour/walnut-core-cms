import * as DialogPrimitive from '@radix-ui/react-dialog';
import type { ReactNode } from 'react';
import { RememberOpener, useReturnFocus } from '../../components/ui/return-focus';

/**
 * The file details on small screens: a sheet that slides up from the bottom over a dimmed list, so
 * the list keeps its place. Radix keeps focus inside and closes it on Esc or a tap outside.
 */
export function DetailsSheet({
    open,
    title,
    onClose,
    children,
}: {
    open: boolean;
    /** The accessible name of the sheet, such as the file name. */
    title: string;
    onClose: () => void;
    children: ReactNode;
}) {
    const { remember, onCloseAutoFocus } = useReturnFocus();

    return (
        <DialogPrimitive.Root open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="drawer-overlay fixed inset-0 z-50 bg-black/50" />
                <DialogPrimitive.Content
                    onCloseAutoFocus={onCloseAutoFocus}
                    aria-describedby={undefined}
                    className="sheet-panel fixed inset-x-0 bottom-0 z-50 max-h-[90dvh] overflow-y-auto overscroll-contain rounded-t-2xl border-t bg-card shadow-xl focus-visible:outline-none [&>aside]:rounded-none [&>aside]:border-0"
                >
                    <RememberOpener {...remember} />
                    <DialogPrimitive.Title className="sr-only">{title}</DialogPrimitive.Title>
                    <div
                        aria-hidden="true"
                        className="mx-auto mt-2 h-1 w-10 rounded-full bg-muted"
                    />
                    {children}
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}
