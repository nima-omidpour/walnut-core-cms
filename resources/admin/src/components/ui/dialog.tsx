import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import type { ComponentProps, HTMLAttributes } from 'react';
import { cn } from '../../lib/utils';
import { RememberOpener, useReturnFocus } from './return-focus';

export const Dialog = DialogPrimitive.Root;
export const DialogTrigger = DialogPrimitive.Trigger;
export const DialogClose = DialogPrimitive.Close;

export function DialogContent({
    className,
    children,
    closeLabel,
    ...props
}: ComponentProps<typeof DialogPrimitive.Content> & { closeLabel?: string }) {
    const { t } = useTranslation();
    const { remember, onCloseAutoFocus } = useReturnFocus();

    return (
        <DialogPrimitive.Portal>
            <DialogPrimitive.Overlay className="modal-overlay fixed inset-0 z-50 bg-black/50" />
            {/* Radix traps focus inside and closes on Esc; focus then goes back to the opener. */}
            <DialogPrimitive.Content
                onCloseAutoFocus={onCloseAutoFocus}
                className={cn(
                    'modal-panel fixed start-1/2 top-1/2 z-50 grid w-full max-w-lg -translate-y-1/2 gap-4 rounded-lg border bg-popover p-6 text-popover-foreground shadow-lg ltr:-translate-x-1/2 rtl:translate-x-1/2',
                    className,
                )}
                {...props}
            >
                <RememberOpener {...remember} />
                {children}
                <DialogPrimitive.Close
                    aria-label={closeLabel ?? t('common.close')}
                    className="absolute end-0.5 top-0.5 flex size-11 items-center justify-center rounded-lg opacity-70 hover:opacity-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <X className="size-4" aria-hidden="true" />
                </DialogPrimitive.Close>
            </DialogPrimitive.Content>
        </DialogPrimitive.Portal>
    );
}

export function DialogHeader({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
    return <div className={cn('flex flex-col gap-1.5 pe-6 text-start', className)} {...props} />;
}

export function DialogFooter({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
    return <div className={cn('flex flex-row justify-end gap-2', className)} {...props} />;
}

export function DialogTitle({ className, ...props }: ComponentProps<typeof DialogPrimitive.Title>) {
    return <DialogPrimitive.Title className={cn('text-lg font-semibold', className)} {...props} />;
}

export function DialogDescription({
    className,
    ...props
}: ComponentProps<typeof DialogPrimitive.Description>) {
    return (
        <DialogPrimitive.Description
            className={cn('text-sm text-muted-foreground', className)}
            {...props}
        />
    );
}
