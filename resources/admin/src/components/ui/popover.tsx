import * as PopoverPrimitive from '@radix-ui/react-popover';
import type { ComponentProps } from 'react';
import { cn } from '../../lib/utils';

export const Popover = PopoverPrimitive.Root;
export const PopoverTrigger = PopoverPrimitive.Trigger;

/** Radix gives it the role of a dialog, so pass an `aria-label`. */
export function PopoverContent({
    className,
    align = 'start',
    sideOffset = 4,
    ...props
}: ComponentProps<typeof PopoverPrimitive.Content>) {
    return (
        <PopoverPrimitive.Portal>
            <PopoverPrimitive.Content
                align={align}
                sideOffset={sideOffset}
                // Focus goes back to the button, unless the choice made here put it somewhere: a new
                // block's first field, the text that got a link.
                onCloseAutoFocus={(event) => {
                    if (document.activeElement !== document.body) {
                        event.preventDefault();
                    }
                }}
                className={cn(
                    'popup-panel z-50 rounded-md border bg-popover p-3 text-popover-foreground shadow-md outline-none',
                    className,
                )}
                {...props}
            />
        </PopoverPrimitive.Portal>
    );
}
