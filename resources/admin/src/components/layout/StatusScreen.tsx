import { use, type ReactNode } from 'react';
import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { InsideMain } from '../../lib/inside-main';
import { useDocumentTitle } from '../../lib/use-document-title';
import { Button } from '../ui/button';

function StatusScreen({
    title,
    hint,
    children,
}: {
    title: string;
    hint: string;
    children: ReactNode;
}) {
    useDocumentTitle(title);
    const insideMain = use(InsideMain);
    const content = (
        <div
            role="alert"
            className="mx-auto flex min-h-[60vh] max-w-md flex-col items-center justify-center gap-3 p-6 text-center"
        >
            <h1 className="text-xl font-bold">{title}</h1>
            <p className="text-sm text-muted-foreground">{hint}</p>
            <div className="mt-2 flex flex-wrap justify-center gap-2">{children}</div>
        </div>
    );

    // An unknown address has no layout around it.
    return insideMain ? content : <main>{content}</main>;
}

/** For an address in the admin that leads nowhere. */
export function NotFoundScreen() {
    const { t } = useTranslation();
    return (
        <StatusScreen title={t('status.notFound')} hint={t('status.notFoundHint')}>
            <Button asChild>
                <Link to="/">{t('status.toDashboard')}</Link>
            </Button>
        </StatusScreen>
    );
}

/**
 * For a screen that could not be opened: the server did not answer, or its script is gone after an
 * update. Loading the page again solves both, so that is what the button does.
 */
export function UnexpectedErrorScreen() {
    const { t } = useTranslation();
    return (
        <StatusScreen title={t('status.failed')} hint={t('status.failedHint')}>
            <Button onClick={() => window.location.reload()}>{t('status.retry')}</Button>
        </StatusScreen>
    );
}
