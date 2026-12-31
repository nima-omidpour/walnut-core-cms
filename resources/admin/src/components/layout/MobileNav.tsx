import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import type { CurrentUserData } from '../../types/generated';
import { SidebarContent } from './Sidebar';
import { RememberOpener, useReturnFocus } from '../ui/return-focus';

/**
 * The phone menu: a drawer that slides in from the start side (the right in Persian) over a dimmed
 * page. Radix keeps focus inside, closes it on Esc or a tap outside, and a link closes it too.
 */
export function MobileNav({
    user,
    open,
    onOpenChange,
}: {
    user: CurrentUserData;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const { t } = useTranslation();

    const { remember, onCloseAutoFocus } = useReturnFocus();

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="drawer-overlay fixed inset-0 z-50 bg-black/50 md:hidden" />
                <DialogPrimitive.Content
                    onCloseAutoFocus={onCloseAutoFocus}
                    aria-describedby={undefined}
                    className="drawer-panel fixed inset-y-0 start-0 z-50 w-72 max-w-[85vw] overflow-y-auto border-e bg-card shadow-xl focus-visible:outline-none md:hidden"
                >
                    <RememberOpener {...remember} />
                    <DialogPrimitive.Title className="sr-only">
                        {t('nav.label')}
                    </DialogPrimitive.Title>
                    <SidebarContent
                        user={user}
                        className="min-h-full pt-14"
                        onNavigate={() => onOpenChange(false)}
                    />
                    <DialogPrimitive.Close
                        aria-label={t('common.close')}
                        className="absolute end-3 top-3 flex size-11 items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <X className="size-5" aria-hidden="true" />
                    </DialogPrimitive.Close>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}
