/**
 * The site's name, from the admin shell's `<meta name="walnut-site-name">` (task 1.16); empty
 * when the page has none (tests, or a shell from an older build).
 */
export function siteName(): string {
    return (
        document.querySelector<HTMLMetaElement>('meta[name="walnut-site-name"]')?.content.trim() ??
        ''
    );
}
