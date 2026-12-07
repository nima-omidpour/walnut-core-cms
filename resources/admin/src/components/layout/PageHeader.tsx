import type { ReactNode } from 'react';
import { useDocumentTitle } from '../../lib/use-document-title';

/**
 * The top of every screen (docs/05): title, a one-line description, and the primary action
 * (an accent button) on the end side, with any secondary actions beside it.
 */
export function PageHeader({
    title,
    description,
    actions,
}: {
    title: string;
    description?: string;
    actions?: ReactNode;
}) {
    useDocumentTitle(title);

    return (
        <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 className="text-2xl font-bold">{title}</h1>
                {description !== undefined && (
                    <p className="mt-1 text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            {actions !== undefined && <div className="flex flex-wrap gap-2">{actions}</div>}
        </div>
    );
}
