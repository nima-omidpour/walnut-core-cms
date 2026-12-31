import { useId, type ReactNode } from 'react';

/** The frame of a dashboard card: a titled section, with an optional link on the end side. */
export function DashboardCard({
    title,
    action,
    children,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    const headingId = useId();
    return (
        <section aria-labelledby={headingId} className="rounded-xl border bg-card p-6">
            <div className="mb-3 flex flex-wrap items-center justify-between gap-x-3">
                <h2 id={headingId} className="text-base font-bold">
                    {title}
                </h2>
                {action}
            </div>
            {children}
        </section>
    );
}

/** A row separated from the next by a thin line, as in the approved design. */
export function CardList({ children }: { children: ReactNode }) {
    return <ul className="divide-y border-t">{children}</ul>;
}

export function CardEmpty({ children }: { children: ReactNode }) {
    return <p className="border-t pt-4 text-sm text-muted-foreground">{children}</p>;
}
