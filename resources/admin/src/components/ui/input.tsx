import type { InputHTMLAttributes, Ref } from 'react';
import { autoDir, cn } from '../../lib/utils';

export type InputProps = InputHTMLAttributes<HTMLInputElement> & { ref?: Ref<HTMLInputElement> };

export function Input({ className, type, dir, ...props }: InputProps) {
    // `dir="auto"` follows the typed text; while empty the placeholder keeps the page direction.
    const direction = dir === 'auto' ? autoDir(props.value ?? props.defaultValue) : dir;
    return (
        <input
            type={type}
            dir={direction}
            className={cn(
                'flex h-11 w-full rounded-lg border border-input bg-card px-3 py-1 text-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive',
                className,
            )}
            {...props}
        />
    );
}
