import { useEffect } from 'react';

/** The site name the admin shell prints (resources/views/admin/shell.blade.php). */
function siteName(): string {
    return (
        document.querySelector('meta[name="walnut-site-name"]')?.getAttribute('content') ?? ''
    ).trim();
}

/** Names the browser tab after the screen, so screens can be told apart (WCAG 2.4.2). */
export function useDocumentTitle(title: string): void {
    useEffect(() => {
        const site = siteName();
        document.title = [title, site].filter((part) => part !== '').join(' | ');

        return () => {
            document.title = site;
        };
    }, [title]);
}
