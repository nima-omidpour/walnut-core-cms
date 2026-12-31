import * as ToolbarPrimitive from '@radix-ui/react-toolbar';
import type { ComponentProps, ReactNode } from 'react';
import { useDirection } from '../../components/direction-provider';
import { cn } from '../../lib/utils';

/**
 * A toolbar with one tab stop: arrow keys move between its buttons, Home and End jump to the
 * ends. Arrows follow the reading direction, so in Persian (RTL) ← moves to the next button.
 */
export function Toolbar({ className, ...props }: ComponentProps<typeof ToolbarPrimitive.Root>) {
    const { dir } = useDirection();

    return (
        <ToolbarPrimitive.Root
            dir={dir}
            className={cn('flex flex-wrap items-center gap-0.5 in-disabled:hidden', className)}
            {...props}
        />
    );
}

const BUTTON =
    'inline-flex size-9 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-40 aria-pressed:bg-highlight aria-pressed:text-highlight-foreground';

export function ToolbarButton({
    label,
    shortcut,
    children,
    className,
    pressed,
    ...props
}: Omit<ComponentProps<typeof ToolbarPrimitive.Button>, 'aria-label' | 'title'> & {
    label: string;
    /** Shown in the tooltip, such as "Ctrl+B". */
    shortcut?: string;
    /** For on/off buttons (bold, italic): their current state. */
    pressed?: boolean;
    children: ReactNode;
}) {
    return (
        <ToolbarPrimitive.Button
            type="button"
            aria-label={label}
            title={shortcut === undefined ? label : `${label} (${shortcut})`}
            aria-pressed={pressed}
            aria-keyshortcuts={shortcut?.replace('Ctrl', 'Control')}
            className={cn(BUTTON, className)}
            {...props}
        >
            {children}
        </ToolbarPrimitive.Button>
    );
}

export function ToolbarSeparator() {
    return <ToolbarPrimitive.Separator className="mx-1 h-5 w-px bg-border" />;
}
