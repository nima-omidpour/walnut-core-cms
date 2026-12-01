import { useEffect, useRef, type InputHTMLAttributes } from 'react';
import { cn } from '../../lib/utils';

export type CheckboxProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> & {
    /** The mixed state of a "select all" box when only some rows are selected. */
    indeterminate?: boolean;
};

/** A native checkbox (keyboard and screen reader behaviour for free), styled with the tokens. */
export function Checkbox({ className, indeterminate = false, ...props }: CheckboxProps) {
    const ref = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (ref.current !== null) {
            ref.current.indeterminate = indeterminate;
        }
    }, [indeterminate]);

    return (
        <input
            ref={ref}
            type="checkbox"
            className={cn(
                'size-4 rounded-sm border border-input accent-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50',
                className,
            )}
            {...props}
        />
    );
}
