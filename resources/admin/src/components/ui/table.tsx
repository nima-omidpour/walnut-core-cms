import type { HTMLAttributes, TdHTMLAttributes, ThHTMLAttributes } from 'react';
import { cn } from '../../lib/utils';

export function Table({ className, ...props }: HTMLAttributes<HTMLTableElement>) {
    return (
        <div className="w-full overflow-x-auto rounded-xl border bg-card">
            <table className={cn('w-full caption-top text-sm', className)} {...props} />
        </div>
    );
}

export function TableHeader(props: HTMLAttributes<HTMLTableSectionElement>) {
    return <thead {...props} />;
}

export function TableBody({ className, ...props }: HTMLAttributes<HTMLTableSectionElement>) {
    return <tbody className={cn('[&_tr:last-child]:border-0', className)} {...props} />;
}

export function TableRow({ className, ...props }: HTMLAttributes<HTMLTableRowElement>) {
    return (
        <tr
            className={cn(
                'border-b transition-colors hover:bg-muted/50 data-[selected=true]:bg-muted',
                className,
            )}
            {...props}
        />
    );
}

export function TableHead({ className, ...props }: ThHTMLAttributes<HTMLTableCellElement>) {
    return (
        <th
            className={cn(
                'h-10 px-3 text-start align-middle font-medium text-muted-foreground',
                className,
            )}
            {...props}
        />
    );
}

export function TableCell({ className, ...props }: TdHTMLAttributes<HTMLTableCellElement>) {
    return <td className={cn('p-3 align-middle', className)} {...props} />;
}

export function TableCaption({ className, ...props }: HTMLAttributes<HTMLTableCaptionElement>) {
    return (
        <caption
            className={cn('mb-2 text-start text-sm text-muted-foreground', className)}
            {...props}
        />
    );
}
